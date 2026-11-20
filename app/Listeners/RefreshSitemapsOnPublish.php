<?php

namespace App\Listeners;

use App\Actions\Seo\RequestSitemapRefresh;
use App\Events\EntityPublished;

/**
 * CMS-PUB-006 step 2: a publish (first time, or "Publish changes" to something already live) asks for
 * the debounced sitemap rebuild (SEO-TEC-011).
 */
final class RefreshSitemapsOnPublish
{
    public function __construct(private readonly RequestSitemapRefresh $request) {}

    public function handle(EntityPublished $event): void
    {
        $this->request->handle();
    }
}
