<?php

namespace App\Jobs;

use App\Actions\Cdn\PurgeCloudflare;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

/**
 * The queued half of `RequestCdnPurge`. A failed call is retried after 1 and 5 minutes; after that the
 * short CDN lifetime (s-maxage 300 s) removes the stale page on its own, so the failure is only reported.
 */
class PurgeCloudflareCache implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /**
     * @param  list<string>|null  $paths
     */
    public function __construct(public readonly ?array $paths = null) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(PurgeCloudflare $purge): void
    {
        $result = $purge->handle($this->paths);

        if (! $result['ok']) {
            throw new RuntimeException('Cloudflare purge failed: '.$result['message']);
        }
    }
}
