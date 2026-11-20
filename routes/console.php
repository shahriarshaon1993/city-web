<?php

use App\Queries\Admin\SystemStatus;
use App\Support\Ssr\SnapshotGateway;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ARC-012 (phase 20.1). The host cron runs `schedule:run` every minute (DEP-CRON-01). All clock times are
// Asia/Dhaka, the client's night, so the heavy jobs never meet visitors or editors.

// ADM-SCR-18: the Maintenance screen reads this heartbeat as "last scheduler run".
Schedule::call(fn () => Cache::forever(SystemStatus::SCHEDULER_KEY, now()->getTimestamp()))->everyMinute()->name('scheduler-heartbeat');

// ARC-012 / CMS-PUB-003: every minute publish what is due (scheduled items, pending revisions), then
// run the queue worker for 50 s (media conversions, notifications, snapshots, exports). Shared hosting
// has no daemon, so the host cron's `schedule:run` is the only process.
Schedule::command('publishing:run')->everyMinute()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50 --queue=default,notifications,media,snapshots,exports')
    ->everyMinute()
    ->withoutOverlapping();

// FR-CAR-003 / ARC-012: an open job whose deadline has passed closes at 00:05.
Schedule::command('careers:close-expired')->dailyAt('00:05')->timezone('Asia/Dhaka');

// SEO-TEC-011 / ARC-012: the nightly sitemap rebuild (publishing also rebuilds them, debounced 2 minutes).
Schedule::command('sitemaps:generate')->dailyAt('02:00')->timezone('Asia/Dhaka');

// ARC-012 prune window, 02:15. Each command is short; at the same minute the scheduler runs them one after
// the other.
Schedule::command('activitylog:clean')->dailyAt('02:15')->timezone('Asia/Dhaka'); // ADM-LOG-004: 365 days
Schedule::command('not-found:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // SEO-TEC-009: not seen for 90 days
Schedule::command('errors:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // SEO-ANA-006: newest 200 groups of 30 days
Schedule::command('webhooks:prune')->dailyAt('02:15')->timezone('Asia/Dhaka'); // FR-LEAD-012: delivery log 30 days
Schedule::command('snapshots:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // SEO-REN-05: old builds, misses older than a week
Schedule::command('transfers:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // ADM-IO-001: expired export links, unconfirmed uploads
Schedule::command('applications:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // NFR-PRIV-04: 12 months, with the CVs
Schedule::command('leads:hash-ips')->dailyAt('02:15')->timezone('Asia/Dhaka'); // NFR-PRIV-04: lead IPs older than 90 days become hashes
Schedule::command('recycle-bin:purge')->dailyAt('02:15')->timezone('Asia/Dhaka'); // DEL-06: soft-deleted items past their date
Schedule::command('queue:prune-failed --hours=720')->dailyAt('02:15')->timezone('Asia/Dhaka'); // failed jobs are kept 30 days
Schedule::command('auth:clear-resets')->dailyAt('02:15')->timezone('Asia/Dhaka'); // expired password-reset tokens

// 02:30 is the nightly snapshot render, started by GitHub's own cron (.github/workflows/snapshots.yml).

// NFR-BAK-01: old archives go first so the new one always has room, then the database + storage/app archive at 03:00.
// In the background so a long dump never holds up the every-minute publishing and queue commands; a second
// run cannot start while one is going. Failures mail BACKUP_NOTIFY_EMAIL (config/backup.php).
Schedule::command('backup:clean')->dailyAt('02:45')->timezone('Asia/Dhaka')->withoutOverlapping(120);
Schedule::command('backup:run')->dailyAt('03:00')->timezone('Asia/Dhaka')->runInBackground()->withoutOverlapping(120);
// A missing or oversized backup is noticed by 08:00 even when the run itself never reported anything.
Schedule::command('backup:monitor')->dailyAt('08:00')->timezone('Asia/Dhaka');

// SEO-REN-09: at 03:00 Dhaka the nightly render is done; the coverage is measured, the Snapshots / Maintenance /
// Dashboard screens read it, and below 95 % the people who manage SEO are notified once (DEC-102).
Schedule::command('snapshots:check --notify')->dailyAt('03:00')->timezone('Asia/Dhaka')->when(SnapshotGateway::active(...));

// §10.8: one "follow-ups due today" digest per assignee at 09:00.
Schedule::command('leads:notify-follow-ups')->dailyAt('09:00')->timezone('Asia/Dhaka');
