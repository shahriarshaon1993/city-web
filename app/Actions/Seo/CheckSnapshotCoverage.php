<?php

namespace App\Actions\Seo;

use App\Actions\Notifications\NotifySnapshotCoverageLow;
use App\Models\SsrSnapshot;
use App\Support\Seo\SnapshotUrls;
use App\Support\Ssr\AssetVersion;
use App\Support\Ssr\PropsHasher;
use App\Support\Ssr\RendererRequest;
use App\Support\Ssr\SnapshotUrl;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * SEO-REN-09: coverage = published addresses with a snapshot whose props hash matches the page as it is
 * now, divided by all published addresses (the sitemap lists). The page data of every address is asked
 * from the application itself, in-process, so the hash is the one `SnapshotGateway` would compute. The
 * result is kept in the cache for the Snapshots, Maintenance and Dashboard screens; below the threshold,
 * people who manage SEO get one notification (`$notify`).
 *
 * @phpstan-type Problem array{path: string, state: 'missing'|'stale'}
 * @phpstan-type Health array{checked_at: string, total: int, current: int, stale: int, missing: int, unavailable: int, coverage: float, threshold: int, problems: list<Problem>}
 */
final class CheckSnapshotCoverage
{
    public const string CACHE_KEY = 'snapshots:health';

    /** The screens list this many problem addresses. */
    private const int PROBLEMS_SHOWN = 100;

    public function __construct(private readonly Kernel $kernel, private readonly NotifySnapshotCoverageLow $notifyLow) {}

    /**
     * @return Health
     */
    public function handle(bool $notify = false): array
    {
        $version = AssetVersion::current();
        $stored = SsrSnapshot::query()->pluck('props_hash', 'url_hash');
        $problems = [];
        $current = $stale = $missing = $unavailable = 0;

        // Every internal request would otherwise write a session row.
        $sessionDriver = config('session.driver');
        config(['session.driver' => 'array']);

        try {
            foreach (SnapshotUrls::published() as $path) {
                $expected = $this->propsHash($path, $version);

                if ($expected === null) {
                    $unavailable++;

                    continue;
                }

                $key = SnapshotUrl::hash(SnapshotUrl::normalise($path) ?? $path);

                if (! isset($stored[$key])) {
                    $missing++;
                    $problems[] = ['path' => $path, 'state' => 'missing'];
                } elseif (hash_equals((string) $stored[$key], $expected)) {
                    $current++;
                } else {
                    $stale++;
                    $problems[] = ['path' => $path, 'state' => 'stale'];
                }
            }
        } finally {
            config(['session.driver' => $sessionDriver]);
        }

        $total = $current + $stale + $missing;
        $threshold = (int) config('snapshots.coverage_threshold');
        $coverage = $total === 0 ? 100.0 : round($current / $total * 100, 1);

        /** @var Health $health */
        $health = [
            'checked_at' => now()->toIso8601String(),
            'total' => $total,
            'current' => $current,
            'stale' => $stale,
            'missing' => $missing,
            'unavailable' => $unavailable,
            'coverage' => $coverage,
            'threshold' => $threshold,
            'problems' => array_slice($problems, 0, self::PROBLEMS_SHOWN),
        ];

        Cache::forever(self::CACHE_KEY, $health);

        if ($notify && $total > 0 && $coverage < $threshold) {
            $this->notifyLow->handle($coverage, $current, $total);
        }

        return $health;
    }

    /**
     * The hash of the page data of one address, or null when it does not answer 200 (a redirect, a 404).
     */
    private function propsHash(string $path, string $version): ?string
    {
        try {
            $request = Request::create(rtrim((string) config('app.url'), '/').$path, 'GET', server: [
                'HTTP_X_INERTIA' => 'true',
                'HTTP_X_INERTIA_VERSION' => $version,
                'HTTP_ACCEPT' => 'text/html, application/xhtml+xml',
                'HTTP_'.strtoupper(str_replace('-', '_', RendererRequest::HEADER)) => (string) config('snapshots.token'),
            ]);

            $response = $this->kernel->handle($request);

            if ($response->getStatusCode() !== 200) {
                return null;
            }

            /** @var mixed $page */
            $page = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);

            return is_array($page) ? PropsHasher::hash($page) : null;
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
