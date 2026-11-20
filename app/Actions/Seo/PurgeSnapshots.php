<?php

namespace App\Actions\Seo;

use App\Models\SnapshotMiss;
use App\Models\SsrSnapshot;
use App\Support\Ssr\AssetVersion;

/**
 * SEO-REN-05: the nightly clean-up. Snapshots older than 7 days that belong to another asset version
 * can never match again; one that has not been re-rendered for 30 days belongs to an address that left
 * the sitemaps. Miss counts older than 7 days are dropped.
 */
final class PurgeSnapshots
{
    public const int OTHER_VERSION_DAYS = 7;

    public const int UNRENDERED_DAYS = 30;

    /**
     * @return array{other_version: int, unrendered: int, misses: int}
     */
    public function handle(): array
    {
        return [
            'other_version' => SsrSnapshot::query()
                ->where('asset_version', '!=', AssetVersion::current())
                ->where('rendered_at', '<', now()->subDays(self::OTHER_VERSION_DAYS))
                ->delete(),
            'unrendered' => SsrSnapshot::query()->where('rendered_at', '<', now()->subDays(self::UNRENDERED_DAYS))->delete(),
            'misses' => SnapshotMiss::query()->where('last_missed_at', '<', now()->subDays(SnapshotMiss::RETENTION_DAYS))->delete(),
        ];
    }
}
