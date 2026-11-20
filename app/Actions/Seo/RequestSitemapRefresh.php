<?php

namespace App\Actions\Seo;

use App\Enums\SitemapSection;
use App\Jobs\RefreshSitemaps;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * CMS-PUB-006 step 2 / SEO-TEC-011: keeps the sitemaps true after content changes. Without sections,
 * the change went live (or changed while live): the rebuild waits two minutes, so a burst of publishes
 * costs one run. With sections, something stopped being public (unpublished, archived, deleted, a closed
 * job) and those files are rebuilt as soon as the change is committed (SEO-TEC-012). It never stops the
 * change itself.
 */
final class RequestSitemapRefresh
{
    /** SEO-TEC-011. */
    public const int DEBOUNCE_MINUTES = 2;

    /** Set while a delayed rebuild waits; expires on its own if the queue never runs it. */
    public const string FLAG = 'sitemaps:refresh-queued';

    public function __construct(private readonly GenerateSitemaps $generate) {}

    /**
     * @param  list<SitemapSection>|null  $immediately
     */
    public function handle(?array $immediately = null): void
    {
        if ($immediately !== null) {
            DB::afterCommit(function () use ($immediately): void {
                try {
                    $this->generate->handle($immediately);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });

            return;
        }

        try {
            if (Cache::add(self::FLAG, true, now()->addMinutes(self::DEBOUNCE_MINUTES + 10))) {
                RefreshSitemaps::dispatch()->delay(now()->addMinutes(self::DEBOUNCE_MINUTES))->afterCommit();
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
