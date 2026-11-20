<?php

namespace App\Actions\Seo;

use App\Models\SnapshotMiss;
use App\Support\Ssr\SnapshotUrl;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * SEO-REN-06: counts one request that got the client-rendered shell because no matching snapshot existed.
 * New addresses stop being added past `SnapshotMiss::MAX_ROWS`; known ones keep counting.
 */
final class RecordSnapshotMiss
{
    public function handle(string $url): void
    {
        $hash = SnapshotUrl::hash($url);

        $updated = SnapshotMiss::query()->where('url_hash', $hash)->update([
            'misses' => DB::raw('misses + 1'),
            'last_missed_at' => now(),
        ]);

        if ($updated > 0 || SnapshotMiss::query()->count() >= SnapshotMiss::MAX_ROWS) {
            return;
        }

        try {
            SnapshotMiss::query()->create([
                'url_hash' => $hash,
                'url' => $url,
                'misses' => 1,
                'first_missed_at' => now(),
                'last_missed_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Another request recorded the same address a moment ago; its row counts.
        }
    }
}
