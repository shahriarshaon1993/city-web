<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * DM-SNAP: the pre-rendered markup of one public address, uploaded by the GitHub renderer
 * (SEO-REN-02) and served by `SnapshotGateway` only while `props_hash` still matches the page.
 * Monitoring-style data: replaced on every render, purged nightly, never in the Recycle bin.
 *
 * @property int $id
 * @property string $url_hash
 * @property string $url
 * @property string $props_hash
 * @property string $asset_version
 * @property string $body
 * @property Carbon $rendered_at
 */
#[Fillable(['url_hash', 'url', 'props_hash', 'asset_version', 'body', 'rendered_at'])]
class SsrSnapshot extends Model
{
    public $timestamps = false;

    protected $table = 'ssr_snapshots';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rendered_at' => 'datetime',
        ];
    }
}
