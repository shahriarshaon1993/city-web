<?php

namespace App\Actions\Seo;

use App\Jobs\DispatchSnapshotRender;
use App\Support\Ssr\SnapshotGateway;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * CMS-PUB-006 step 3 / SEO-REN-04 (a): a publish, unpublish or archive remembers the addresses it touches;
 * two minutes after the first one, a single queued job sends them to GitHub together, so a burst of
 * changes costs one workflow run. Does nothing (and costs nothing) until the pipeline is set up, and it
 * never stops the change itself. `null` = everything (a change that reaches every page, such as a menu).
 */
final class RequestSnapshotRender
{
    /** The addresses waiting for the next dispatch. */
    public const string PENDING = 'snapshots:pending';

    /** Set while a delayed dispatch waits; expires on its own if the queue never runs it. */
    public const string FLAG = 'snapshots:dispatch-queued';

    public const string LOCK = 'snapshots:pending-lock';

    /**
     * @param  list<string>|null  $paths
     */
    public function handle(?array $paths = null): void
    {
        if (! SnapshotGateway::active() || ! TriggerSnapshotRender::configured()) {
            return;
        }

        try {
            Cache::lock(self::LOCK, 5)->block(3, function () use ($paths): void {
                $pending = self::read();

                if ($paths === null) {
                    $pending['all'] = true;
                } else {
                    foreach ($paths as $path) {
                        $pending['paths'][$path] = true;
                    }
                }

                Cache::put(self::PENDING, $pending, now()->addDay());
            });

            $minutes = (int) config('snapshots.debounce_minutes');

            if (Cache::add(self::FLAG, true, now()->addMinutes($minutes + 10))) {
                DispatchSnapshotRender::dispatch()->delay(now()->addMinutes($minutes))->afterCommit();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * Takes everything that is waiting (and clears it).
     *
     * @return array{all: bool, paths: list<string>}
     */
    public static function take(): array
    {
        $taken = Cache::lock(self::LOCK, 5)->block(3, function (): array {
            $pending = self::read();

            Cache::forget(self::PENDING);

            return $pending;
        });

        return ['all' => $taken['all'], 'paths' => array_map('strval', array_keys($taken['paths']))];
    }

    /**
     * @return array{all: bool, paths: array<string, true>}
     */
    private static function read(): array
    {
        $pending = Cache::get(self::PENDING);

        return [
            'all' => is_array($pending) && ($pending['all'] ?? false) === true,
            'paths' => is_array($pending) && is_array($pending['paths'] ?? null) ? $pending['paths'] : [],
        ];
    }
}
