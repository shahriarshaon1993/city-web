<?php

namespace App\Console\Commands;

use App\Actions\Cdn\PurgeCloudflare;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cdn:purge')]
#[Description('Clear every page Cloudflare keeps for the site (CMS-CACHE-005); the deploy workflow runs it after the release switch')]
class PurgeCdnCommand extends Command
{
    public function handle(PurgeCloudflare $purge): int
    {
        if (! PurgeCloudflare::configured()) {
            $this->components->warn('Cloudflare is not connected (Settings → Cloudflare); nothing to purge.');

            return self::SUCCESS;
        }

        $result = $purge->handle();

        $this->{$result['ok'] ? 'info' : 'error'}($result['message']);

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
