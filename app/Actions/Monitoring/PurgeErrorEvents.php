<?php

namespace App\Actions\Monitoring;

use App\Models\ErrorEvent;

/**
 * SEO-ANA-006: the Errors view keeps the newest 200 groups and nothing older than 30 days
 * (nightly, `errors:purge`).
 */
final class PurgeErrorEvents
{
    public function handle(): int
    {
        $removed = ErrorEvent::query()->where('last_seen_at', '<', now()->subDays(ErrorEvent::RETENTION_DAYS))->delete();

        // Everything ranked after the 200th newest group.
        $surplus = ErrorEvent::query()->orderByDesc('last_seen_at')->orderByDesc('id')->skip(ErrorEvent::KEEP)->take(PHP_INT_MAX)->pluck('id');

        foreach ($surplus->chunk(500) as $chunk) {
            $removed += ErrorEvent::query()->whereKey($chunk->all())->delete();
        }

        return $removed;
    }
}
