<?php

namespace App\Console\Commands;

use App\Actions\Seo\PurgeSnapshots;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('snapshots:purge')]
#[Description('Remove snapshots of old asset versions, snapshots no render has refreshed for 30 days, and old miss counts (SEO-REN-05)')]
class PurgeSnapshotsCommand extends Command
{
    public function handle(PurgeSnapshots $purge): int
    {
        $result = $purge->handle();

        $this->info("Removed {$result['other_version']} snapshot(s) of old builds, {$result['unrendered']} unrefreshed snapshot(s) and {$result['misses']} old miss count(s).");

        return self::SUCCESS;
    }
}
