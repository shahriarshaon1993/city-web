<?php

use Spatie\Backup\Notifications\Notifiable;
use Spatie\Backup\Notifications\Notifications\BackupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\BackupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\CleanupHasFailedNotification;
use Spatie\Backup\Notifications\Notifications\CleanupWasSuccessfulNotification;
use Spatie\Backup\Notifications\Notifications\HealthyBackupWasFoundNotification;
use Spatie\Backup\Notifications\Notifications\UnhealthyBackupWasFoundNotification;
use Spatie\Backup\Tasks\Cleanup\Strategies\DefaultStrategy;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumAgeInDays;
use Spatie\Backup\Tasks\Monitor\HealthChecks\MaximumStorageInMegabytes;

/*
| NFR-BAK-01 / ARC-012 (phase 20.1). One archive a night at 03:00 Asia/Dhaka: the database dump plus
| storage/app (originals, private files; regenerable media conversions and the demo sources are left
| out). Archives live on the `backups` disk (storage/backups, outside storage/app, never served) and the
| GitHub workflow `backup-pull.yml` copies the newest one off-site. Retention is 7 daily, 4 weekly and
| 3 monthly. Only failures send mail (to BACKUP_NOTIFY_EMAIL); the Maintenance screen shows the last backup.
*/

$notifyEmail = (string) env('BACKUP_NOTIFY_EMAIL', '');
$failureChannels = $notifyEmail === '' ? [] : ['mail'];

return [

    'backup' => [

        'name' => env('APP_NAME', 'laravel-backup'),

        'source' => [

            'files' => [
                // storage_path() (not base_path()) so a release folder whose storage/ is a symlink to the shared one still backs up the real files.
                'include' => [
                    storage_path('app'),
                ],

                'exclude' => [
                    // CMS-MED-011: a folder media/{id}/ holds the original as {hash}.ext and every regenerable conversion as {hash}-{suffix}.ext.
                    storage_path('app/public/media/*/*-*'),
                    storage_path('app/public/media/*/responsive'),
                    // Developer-only demo photos (DEC-31, not in git, rebuilt by demo:images).
                    storage_path('app/demo-src'),
                    storage_path('app/backup-temp'),
                ],

                'follow_links' => false,

                'ignore_unreadable_directories' => false,

                // Entries are stored as storage/app/… so the off-site job can drop them with one pattern. Files are resolved
                // to their real path, so with a symlinked storage/ (deploy releases) this is the folder that holds the real one.
                'relative_path' => dirname((string) realpath(storage_path())),
            ],

            'databases' => [
                env('DB_CONNECTION', 'mysql'),
            ],
        ],

        'database_dump_compressor' => null,

        'database_dump_file_timestamp_format' => null,

        'database_dump_filename_base' => 'database',

        'database_dump_file_extension' => '',

        'destination' => [

            'compression_method' => ZipArchive::CM_DEFAULT,

            'compression_level' => 9,

            'filename_prefix' => '',

            'disks' => [
                'backups',
            ],

            'continue_on_failure' => false,
        ],

        'temporary_directory' => storage_path('app/backup-temp'),

        // Optional AES-256 on the archive itself; the off-site copy is GPG-encrypted by the workflow either way.
        'password' => env('BACKUP_ARCHIVE_PASSWORD'),

        'encryption' => 'default',

        'verify_backup' => true,

        'tries' => 2,

        'retry_delay' => 30,
    ],

    'notifications' => [

        'notifications' => [
            BackupHasFailedNotification::class => $failureChannels,
            UnhealthyBackupWasFoundNotification::class => $failureChannels,
            CleanupHasFailedNotification::class => $failureChannels,
            // Successes stay silent (the package needs every key).
            BackupWasSuccessfulNotification::class => [],
            HealthyBackupWasFoundNotification::class => [],
            CleanupWasSuccessfulNotification::class => [],
        ],

        'notifiable' => Notifiable::class,

        'mail' => [
            // The package validates the address even when no channel uses it.
            'to' => $notifyEmail !== '' ? $notifyEmail : (string) env('MAIL_FROM_ADDRESS', 'hello@example.com'),

            'from' => [
                'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
                'name' => env('MAIL_FROM_NAME', 'Example'),
            ],
        ],

        'slack' => [
            'webhook_url' => '',
            'channel' => null,
            'username' => null,
            'icon' => null,
        ],

        'discord' => [
            'webhook_url' => '',
            'username' => '',
            'avatar_url' => '',
        ],

        'webhook' => [
            'url' => '',
        ],
    ],

    'log_channel' => null,

    'monitor_backups' => [
        [
            'name' => env('APP_NAME', 'laravel-backup'),
            'disks' => ['backups'],
            'health_checks' => [
                MaximumAgeInDays::class => 1,
                MaximumStorageInMegabytes::class => (int) env('BACKUP_MAX_MB', 5000),
            ],
        ],
    ],

    'cleanup' => [

        'strategy' => DefaultStrategy::class,

        'default_strategy' => [

            // NFR-BAK-01: 7 daily, 4 weekly, 3 monthly.
            'keep_all_backups_for_days' => 0,

            'keep_daily_backups_for_days' => 7,

            'keep_weekly_backups_for_weeks' => 4,

            'keep_monthly_backups_for_months' => 3,

            'keep_yearly_backups_for_years' => 0,

            'delete_oldest_backups_when_using_more_megabytes_than' => (int) env('BACKUP_MAX_MB', 5000),
        ],

        'tries' => 1,

        'retry_delay' => 0,
    ],

];
