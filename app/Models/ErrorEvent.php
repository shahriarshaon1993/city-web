<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * SEO-ANA-006: a distinct server exception or browser error with how often it happened. Written by
 * `RecordErrorEvent`, removed for good (no Recycle bin: it is monitoring data, like the 404 log).
 *
 * @property int $id
 * @property string $fingerprint
 * @property string $channel
 * @property string $source
 * @property string $message
 * @property string|null $exception
 * @property string|null $location
 * @property string|null $url
 * @property string|null $user_agent
 * @property string|null $trace
 * @property int $occurrences
 * @property Carbon $first_seen_at
 * @property Carbon $last_seen_at
 */
#[Fillable(['fingerprint', 'channel', 'source', 'message', 'exception', 'location', 'url', 'user_agent', 'trace', 'occurrences', 'first_seen_at', 'last_seen_at'])]
class ErrorEvent extends Model
{
    public $timestamps = false;

    public const string SERVER = 'server';

    public const string CLIENT = 'client';

    /** The view shows the newest this many; older groups are purged. */
    public const int KEEP = 200;

    public const int RETENTION_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurrences' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }
}
