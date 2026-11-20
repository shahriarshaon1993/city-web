<?php

namespace App\Enums;

/** CMS-CACHE-005: the cache jobs of the Maintenance screen that exist today (Cloudflare joins when Settings → Cloudflare is filled in, 19.4). */
enum CacheTask: string implements Labelled
{
    case Application = 'application';
    case Rebuild = 'rebuild';
    case Sitemaps = 'sitemaps';
    case Snapshots = 'snapshots';
    case Cloudflare = 'cloudflare';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'Clear application cache',
            self::Rebuild => 'Rebuild config, route, view and event caches',
            self::Sitemaps => 'Regenerate sitemaps',
            self::Snapshots => 'Rebuild all page snapshots',
            self::Cloudflare => 'Purge Cloudflare',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Application => 'Forgets stored page data, settings and menus. The next visit rebuilds them, so the first page loads a little slower.',
            self::Rebuild => 'Clears and rebuilds the files Laravel keeps for speed. Run it after a deploy or when a settings change in the file does not show.',
            self::Sitemaps => 'Rebuilds every sitemap file now instead of waiting for the nightly run or the two-minute delay after a publish.',
            self::Snapshots => 'Asks the renderer on GitHub to pre-render every public page again. It takes a few minutes; pages without a current copy load as client-rendered pages meanwhile.',
            self::Cloudflare => 'Clears every page Cloudflare keeps for the site, so the next visit gets a fresh copy. Pages are also cleared one by one when you publish.',
        };
    }
}
