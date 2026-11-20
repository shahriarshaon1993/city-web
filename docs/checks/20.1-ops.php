<?php

/**
 * Phase 20.1 check: the schedule against ARC-012, the backup settings against NFR-BAK-01 and the
 * "Last backup" row of the Maintenance screen. Read-only (no backup is made, nothing is written).
 * The workflows (deploy, rollback, backup-pull) and the restore drill are in the card's manual Test.
 * Run: php artisan tinker --execute "require 'docs/checks/20.1-ops.php';"
 */

use App\Queries\Admin\SystemStatus;
use Illuminate\Console\Scheduling\Schedule;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};

// command => [expression, timezone] as ARC-012 lists them (clock times in Asia/Dhaka).
$expected = [
    'publishing:run' => ['* * * * *', 'UTC'],
    'careers:close-expired' => ['5 0 * * *', 'Asia/Dhaka'],
    'sitemaps:generate' => ['0 2 * * *', 'Asia/Dhaka'],
    'activitylog:clean' => ['15 2 * * *', 'Asia/Dhaka'],
    'not-found:purge' => ['15 2 * * *', 'Asia/Dhaka'],
    'webhooks:prune' => ['15 2 * * *', 'Asia/Dhaka'],
    'snapshots:purge' => ['15 2 * * *', 'Asia/Dhaka'],
    'leads:hash-ips' => ['15 2 * * *', 'Asia/Dhaka'],
    'recycle-bin:purge' => ['15 2 * * *', 'Asia/Dhaka'],
    'backup:clean' => ['45 2 * * *', 'Asia/Dhaka'],
    'backup:run' => ['0 3 * * *', 'Asia/Dhaka'],
    'backup:monitor' => ['0 8 * * *', 'Asia/Dhaka'],
    'leads:notify-follow-ups' => ['0 9 * * *', 'Asia/Dhaka'],
];

$events = collect(app(Schedule::class)->events());

foreach ($expected as $command => [$expression, $zone]) {
    // The command line is quoted differently per OS (Windows: 'artisan' 'cmd'), so match the name as a whole word.
    $event = $events->first(fn ($e) => preg_match('/(^|[\s\'"])'.preg_quote($command, '/').'([\s\'"]|$)/', (string) $e->command) === 1);
    $say("schedule {$command}", $event === null ? null : [$event->expression, $event->timezone ? (string) $event->timezone : null], [$expression, $zone]);
}

$queue = $events->first(fn ($e) => str_contains((string) $e->command, 'queue:work'));
$say('queue worker every minute, 50 s', [$queue?->expression, str_contains((string) $queue?->command, '--max-time=50')], ['* * * * *', true]);

$run = $events->first(fn ($e) => str_contains((string) $e->command, 'backup:run'));
$say('backup:run in the background, no overlap', [$run?->runInBackground, $run?->withoutOverlapping], [true, true]);

// NFR-BAK-01
$say('backup retention (all, daily, weekly, monthly)', [
    config('backup.cleanup.default_strategy.keep_all_backups_for_days'),
    config('backup.cleanup.default_strategy.keep_daily_backups_for_days'),
    config('backup.cleanup.default_strategy.keep_weekly_backups_for_weeks'),
    config('backup.cleanup.default_strategy.keep_monthly_backups_for_months'),
], [0, 7, 4, 3]);
$say('backup destination disk', config('backup.backup.destination.disks'), ['backups']);
$say('backup source', array_map(fn ($p) => str_replace(DIRECTORY_SEPARATOR, '/', $p), config('backup.backup.source.files.include')), [str_replace(DIRECTORY_SEPARATOR, '/', storage_path('app'))]);
$say('conversions and demo sources left out', collect(config('backup.backup.source.files.exclude'))->map(fn ($p) => basename(dirname($p)).'/'.basename($p))->contains('*/*-*'), true);
$say('log channel keeps 14 days', config('logging.channels.daily.max_files'), 14);

// ADM-SCR-18 "Last backup"
$row = collect((new SystemStatus)->data())->firstWhere('label', 'Last backup');
$say('Maintenance row exists', $row !== null, true);
echo 'info Last backup: '.json_encode($row)."\n";
