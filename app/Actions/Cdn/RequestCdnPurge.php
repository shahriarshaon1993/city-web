<?php

namespace App\Actions\Cdn;

use App\Jobs\PurgeCloudflareCache;

/**
 * CMS-CACHE-004 / CMS-PUB-006: a change to public content asks Cloudflare to drop the pages it touches
 * (`null` = every page, e.g. after a menu change). A queued job does the call once the change is
 * committed. Costs nothing and never stops the change when Cloudflare is not connected.
 */
final class RequestCdnPurge
{
    /**
     * @param  list<string>|null  $paths
     */
    public function handle(?array $paths = null): void
    {
        if (! PurgeCloudflare::configured()) {
            return;
        }

        PurgeCloudflareCache::dispatch($paths)->afterCommit();
    }
}
