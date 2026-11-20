<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * SEO-REN-06: an address that was asked for without a matching snapshot, with how often. The
 * Maintenance and Snapshots screens list the last 24 hours. Rows older than 7 days are purged.
 *
 * @property int $id
 * @property string $url_hash
 * @property string $url
 * @property int $misses
 * @property Carbon $first_missed_at
 * @property Carbon $last_missed_at
 */
#[Fillable(['url_hash', 'url', 'misses', 'first_missed_at', 'last_missed_at'])]
class SnapshotMiss extends Model
{
    public $timestamps = false;

    /** Beyond this many tracked addresses a new one is not added (a crawler guessing URLs must not fill the table). */
    public const int MAX_ROWS = 2000;

    public const int RETENTION_DAYS = 7;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'misses' => 'integer',
            'first_missed_at' => 'datetime',
            'last_missed_at' => 'datetime',
        ];
    }
}
