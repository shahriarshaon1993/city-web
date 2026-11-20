<?php

namespace App\Queries\Admin;

use App\Actions\Seo\CheckSnapshotCoverage;
use App\Actions\Seo\TriggerSnapshotRender;
use App\Models\SnapshotMiss;
use App\Models\SsrSnapshot;
use App\Support\Ssr\AssetVersion;
use App\Support\Ssr\SnapshotGateway;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * ADM-SCR-14 Snapshots tab, the Maintenance screen and the dashboard: whether the snapshot pipeline is set
 * up, what is stored, the last coverage check (SEO-REN-09) and the addresses that missed in the last 24
 * hours (SEO-REN-06). Reads only; the numbers of the check come from its cached result.
 *
 * @phpstan-import-type Health from CheckSnapshotCoverage
 */
final class SnapshotStatus
{
    /** The screens list this many missed addresses. */
    private const int MISSES_SHOWN = 50;

    /**
     * @return array{
     *     mode: 'snapshots'|'live'|'off',
     *     secret_set: bool,
     *     token_set: bool,
     *     github_set: bool,
     *     repository: string|null,
     *     stored: int,
     *     current: int,
     *     last_rendered_at: string|null,
     *     health: Health|null,
     *     misses: list<array{id: int, url: string, misses: int, last_missed_at: string}>,
     *     misses_total: int
     * }
     */
    public function handle(): array
    {
        $since = now()->subDay();
        $lastRendered = SsrSnapshot::query()->max('rendered_at');

        return [
            'mode' => self::mode(),
            'secret_set' => filled(config('snapshots.hmac_secret')),
            'token_set' => filled(config('snapshots.token')),
            'github_set' => TriggerSnapshotRender::configured(),
            'repository' => filled(config('snapshots.github_repository')) ? (string) config('snapshots.github_repository') : null,
            'stored' => SsrSnapshot::query()->count(),
            'current' => SsrSnapshot::query()->where('asset_version', AssetVersion::current())->count(),
            'last_rendered_at' => $lastRendered === null ? null : Carbon::parse($lastRendered, 'UTC')->toIso8601String(),
            'health' => self::health(),
            'misses' => array_values(SnapshotMiss::query()
                ->where('last_missed_at', '>=', $since)
                ->orderByDesc('misses')->orderByDesc('last_missed_at')
                ->limit(self::MISSES_SHOWN)
                ->get()
                ->map(fn (SnapshotMiss $miss): array => [
                    'id' => $miss->id,
                    'url' => $miss->url,
                    'misses' => $miss->misses,
                    'last_missed_at' => $miss->last_missed_at->toIso8601String(),
                ])
                ->all()),
            'misses_total' => self::missCount(),
        ];
    }

    /**
     * Snapshots serve pages (shared hosting), live SSR renders them (a VPS), or neither is set up.
     *
     * @return 'snapshots'|'live'|'off'
     */
    public static function mode(): string
    {
        return match (true) {
            (bool) config('inertia.ssr.enabled') => 'live',
            SnapshotGateway::active() => 'snapshots',
            default => 'off',
        };
    }

    /**
     * The last result of the coverage check, or null before the first one.
     *
     * @return Health|null
     */
    public static function health(): ?array
    {
        $stored = Cache::get(CheckSnapshotCoverage::CACHE_KEY);

        if (! is_array($stored)) {
            return null;
        }

        $problems = [];

        foreach (is_array($stored['problems'] ?? null) ? $stored['problems'] : [] as $problem) {
            if (is_array($problem) && is_string($problem['path'] ?? null)) {
                $problems[] = ['path' => $problem['path'], 'state' => ($problem['state'] ?? null) === 'stale' ? 'stale' : 'missing'];
            }
        }

        return [
            'checked_at' => (string) ($stored['checked_at'] ?? ''),
            'total' => (int) ($stored['total'] ?? 0),
            'current' => (int) ($stored['current'] ?? 0),
            'stale' => (int) ($stored['stale'] ?? 0),
            'missing' => (int) ($stored['missing'] ?? 0),
            'unavailable' => (int) ($stored['unavailable'] ?? 0),
            'coverage' => (float) ($stored['coverage'] ?? 0),
            'threshold' => (int) ($stored['threshold'] ?? config('snapshots.coverage_threshold')),
            'problems' => $problems,
        ];
    }

    /** Addresses that missed in the last 24 hours. */
    public static function missCount(): int
    {
        return SnapshotMiss::query()->where('last_missed_at', '>=', now()->subDay())->count();
    }
}
