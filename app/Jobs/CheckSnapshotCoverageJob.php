<?php

namespace App\Jobs;

use App\Actions\Seo\CheckSnapshotCoverage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * SEO-REN-09: "Check now" on the Snapshots screen. Asks the application for the page data of every
 * published address, which takes a minute or two, so it runs on the queue and the screen shows the
 * result once it is done. The scheduled run (`snapshots:check`) does the same without a person.
 */
class CheckSnapshotCoverageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct()
    {
        $this->onQueue('snapshots');
    }

    public function handle(CheckSnapshotCoverage $check): void
    {
        $check->handle();
    }
}
