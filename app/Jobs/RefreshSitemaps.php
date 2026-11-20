<?php

namespace App\Jobs;

use App\Actions\Seo\GenerateSitemaps;
use App\Actions\Seo\RequestSitemapRefresh;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * SEO-TEC-011: the debounced rebuild of every sitemap, queued two minutes after the first publish of a
 * burst (`RequestSitemapRefresh`). It clears the "waiting" flag first, so a publish that lands while it
 * runs schedules the next one; the files are rebuilt from the tables, so nothing is lost.
 */
class RefreshSitemaps implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    public function handle(GenerateSitemaps $generate): void
    {
        Cache::forget(RequestSitemapRefresh::FLAG);

        $generate->handle();
    }
}
