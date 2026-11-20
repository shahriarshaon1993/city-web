<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * §10.8 "snapshot coverage < 95%" (SEO-REN-09): for the people who manage SEO. Database only; it holds
 * the numbers of the check, no personal data. The daily check sends it at most once a day.
 */
class SnapshotCoverageLowNotification extends Notification
{
    public function __construct(public readonly float $coverage, public readonly int $current, public readonly int $total) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'snapshot_coverage_low',
            'title' => 'Snapshot coverage is '.rtrim(rtrim(number_format($this->coverage, 1), '0'), '.').'%',
            'body' => "{$this->current} of {$this->total} pages have an up-to-date pre-rendered copy. The rest load as client-rendered pages until the next render.",
            'url' => route('admin.snapshots.index', [], false),
        ];
    }
}
