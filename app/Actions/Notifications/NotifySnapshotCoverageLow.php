<?php

namespace App\Actions\Notifications;

use App\Models\User;
use App\Notifications\SnapshotCoverageLowNotification;

/**
 * §10.8 / SEO-REN-09: tells everyone who manages SEO that fewer pages than the threshold have an
 * up-to-date pre-rendered copy. Called by the daily check, so it arrives at most once a day.
 */
final class NotifySnapshotCoverageLow
{
    public function handle(float $coverage, int $current, int $total): void
    {
        $managers = User::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user): bool => $user->can('seo.manage'));

        foreach ($managers as $manager) {
            $manager->notify(new SnapshotCoverageLowNotification($coverage, $current, $total));
        }
    }
}
