<?php

namespace App\Console\Commands;

use App\Actions\Monitoring\PurgeErrorEvents;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('errors:purge')]
#[Description('Trim the admin Errors view to the newest 200 groups from the last 30 days (SEO-ANA-006)')]
class PurgeErrorEventsCommand extends Command
{
    public function handle(PurgeErrorEvents $purge): int
    {
        $this->info("Removed {$purge->handle()} error group(s).");

        return self::SUCCESS;
    }
}
