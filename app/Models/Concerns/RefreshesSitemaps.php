<?php

namespace App\Models\Concerns;

use App\Actions\Cdn\RequestCdnPurge;
use App\Actions\Seo\RequestSitemapRefresh;
use App\Actions\Seo\RequestSnapshotRender;
use App\Enums\JobStatus;
use App\Enums\PublishStatus;
use App\Enums\SitemapSection;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Support\Seo\SnapshotUrls;

/**
 * SEO-TEC-011 / SEO-TEC-012: an entity that appears in a sitemap tells the sitemaps when it enters or
 * leaves public view. Entering (published, restored, an open job) asks for the debounced rebuild;
 * leaving (unpublished, archived, deleted, closed) rebuilds the affected files at once. Changes to an
 * already public item arrive through `EntityPublished` (a published revision). The same moments ask the
 * snapshot renderer for the addresses the change touches (SEO-REN-04 (a)), debounced like the sitemaps,
 * and Cloudflare to drop its copy of them (CMS-CACHE-004).
 */
trait RefreshesSitemaps
{
    protected static function bootRefreshesSitemaps(): void
    {
        static::saved(function (self $model): void {
            $wasLive = ! $model->wasRecentlyCreated && $model->isLiveForSitemap(original: true);
            $isLive = $model->isLiveForSitemap();

            if ($wasLive && ! $isLive) {
                app(RequestSitemapRefresh::class)->handle($model->sitemapSections());
                app(RequestSnapshotRender::class)->handle(SnapshotUrls::affectedBy($model));
                app(RequestCdnPurge::class)->handle(SnapshotUrls::affectedBy($model));
            } elseif ($isLive && ($model->wasRecentlyCreated || ! $wasLive)) {
                app(RequestSitemapRefresh::class)->handle();
                app(RequestSnapshotRender::class)->handle(SnapshotUrls::affectedBy($model));
                app(RequestCdnPurge::class)->handle(SnapshotUrls::affectedBy($model));
            }
        });

        static::deleted(function (self $model): void {
            if ($model->isLiveForSitemap()) {
                app(RequestSitemapRefresh::class)->handle($model->sitemapSections());
                app(RequestSnapshotRender::class)->handle(SnapshotUrls::affectedBy($model));
                app(RequestCdnPurge::class)->handle(SnapshotUrls::affectedBy($model));
            }
        });

        static::restored(function (self $model): void {
            if ($model->isLiveForSitemap()) {
                app(RequestSitemapRefresh::class)->handle();
                app(RequestSnapshotRender::class)->handle(SnapshotUrls::affectedBy($model));
                app(RequestCdnPurge::class)->handle(SnapshotUrls::affectedBy($model));
            }
        });
    }

    /** Published (or an open job), not looking at the publish date: the sitemap query checks that. */
    private function isLiveForSitemap(bool $original = false): bool
    {
        $column = $this instanceof JobPost ? 'status' : 'publish_status';
        $value = $original ? $this->getOriginal($column) : $this->getAttribute($column);

        return $value === ($this instanceof JobPost ? JobStatus::Open : PublishStatus::Published);
    }

    /**
     * @return list<SitemapSection>
     */
    private function sitemapSections(): array
    {
        return match (true) {
            $this instanceof Project => [SitemapSection::Projects, SitemapSection::Locations, SitemapSection::Facets],
            $this instanceof Location => [SitemapSection::Locations],
            $this instanceof Post => [SitemapSection::News],
            $this instanceof Page => [SitemapSection::Pages],
            $this instanceof JobPost => [SitemapSection::Careers],
            default => [],
        };
    }
}
