<?php

namespace App\Enums;

/** CMS-CACHE-005: the cache jobs of the Maintenance screen that exist today (sitemaps, snapshots and Cloudflare arrive in 19.x). */
enum CacheTask: string implements Labelled
{
    case Application = 'application';
    case Rebuild = 'rebuild';

    public function label(): string
    {
        return match ($this) {
            self::Application => 'Clear application cache',
            self::Rebuild => 'Rebuild config, route, view and event caches',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Application => 'Forgets stored page data, settings and menus. The next visit rebuilds them, so the first page loads a little slower.',
            self::Rebuild => 'Clears and rebuilds the files Laravel keeps for speed. Run it after a deploy or when a settings change in the file does not show.',
        };
    }
}
