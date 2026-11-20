<?php

namespace App\Jobs;

use App\Actions\Seo\RequestSnapshotRender;
use App\Actions\Seo\TriggerSnapshotRender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * SEO-REN-04 (a): the debounced dispatch, queued two minutes after the first publish of a burst
 * (`RequestSnapshotRender`). It clears the "waiting" flag first, so a publish that lands while it runs
 * schedules the next one. If GitHub cannot be reached the addresses are not lost for good: stale
 * snapshots are never served (the props hash fails), and the nightly run renders everything.
 */
class DispatchSnapshotRender implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 60;

    public function __construct()
    {
        $this->onQueue('snapshots');
    }

    public function handle(TriggerSnapshotRender $trigger): void
    {
        Cache::forget(RequestSnapshotRender::FLAG);

        $pending = RequestSnapshotRender::take();

        if (! $pending['all'] && $pending['paths'] === []) {
            return;
        }

        $result = $trigger->handle($pending['all'] ? null : $pending['paths']);

        if (! $result['ok']) {
            report(new \RuntimeException('Snapshot render request failed: '.$result['message']));
        }
    }
}
