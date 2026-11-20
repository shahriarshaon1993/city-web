<?php

namespace App\Queries\Admin;

use App\Models\ErrorEvent;
use Illuminate\Foundation\Application;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * ADM-SCR-18 / CMP-ADM-INFO: what the Maintenance screen shows about the application and its data.
 * Every row is `{label, value, status, hint}`; `status` drives the dot (ok = success, warning,
 * muted). A probe that fails shows "Unavailable" instead of breaking the screen.
 */
final class SystemStatus
{
    /** Heartbeat written by the scheduler every minute (routes/console.php). */
    public const string SCHEDULER_KEY = 'system:scheduler-last-run';

    /** Expected-return choices, in minutes (sent as `Retry-After`). */
    public const array RETRY_CHOICES = [15, 30, 60, 120, 240, 480, 1440];

    /** A scheduler that has not run for this many minutes is reported as stopped. */
    private const int SCHEDULER_STALE_MINUTES = 5;

    /** A backup older than this is reported as late (nightly run + slack). */
    private const int BACKUP_STALE_HOURS = 26;

    /**
     * @return list<array{label: string, value: string, status: string, hint: string|null}>
     */
    public function application(): array
    {
        $production = app()->isProduction();
        $debug = (bool) config('app.debug');

        return [
            $this->row('Environment', app()->environment(), $production ? 'ok' : 'warning', $production ? null : 'Not production: emails, caching and error pages behave differently.'),
            $this->row('Debug mode', $debug ? 'On' : 'Off', $debug && $production ? 'warning' : ($debug ? 'muted' : 'ok'), $debug && $production ? 'Turn APP_DEBUG off on the live site: it shows internals to visitors.' : null),
            $this->row('Laravel', Application::VERSION),
            $this->row('PHP', PHP_VERSION),
            $this->row('Maintenance mode', app()->maintenanceMode()->active() ? 'On' : 'Off', app()->maintenanceMode()->active() ? 'warning' : 'ok'),
            $this->row('Cache store', (string) config('cache.default')),
        ];
    }

    /**
     * @return list<array{label: string, value: string, status: string, hint: string|null}>
     */
    public function data(): array
    {
        return [
            $this->database(),
            $this->migrations(),
            $this->queue(),
            $this->failedJobs(),
            $this->scheduler(),
            $this->backup(),
            $this->disk(),
            $this->errors(),
        ];
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function database(): array
    {
        try {
            $version = (string) (DB::selectOne('select version() as v')->v ?? '');

            return $this->row('Database', config('database.default').' '.$version);
        } catch (Throwable) {
            return $this->row('Database', 'Unavailable', 'warning', 'The database did not answer.');
        }
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function migrations(): array
    {
        try {
            $migrator = app('migrator');
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]));
            $pending = count(array_diff($files, $migrator->getRepository()->getRan()));

            return $pending === 0
                ? $this->row('Migrations', 'Up to date', 'ok')
                : $this->row('Migrations', $pending.' pending', 'warning', 'Run php artisan migrate on the server.');
        } catch (Throwable) {
            return $this->row('Migrations', 'Unavailable', 'warning');
        }
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function queue(): array
    {
        $connection = (string) config('queue.default');

        if ($connection !== 'database') {
            return $this->row('Queue', $connection === 'sync' ? 'Runs immediately (sync)' : $connection, 'muted');
        }

        try {
            $waiting = DB::table((string) config('queue.connections.database.table', 'jobs'))->count();

            return $this->row('Queue', $waiting === 0 ? 'Empty' : $waiting.' waiting', $waiting > 100 ? 'warning' : 'ok', $waiting > 100 ? 'Jobs are piling up: check that the scheduler runs every minute.' : null);
        } catch (Throwable) {
            return $this->row('Queue', 'Unavailable', 'warning');
        }
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function failedJobs(): array
    {
        try {
            $failed = DB::table((string) config('queue.failed.table', 'failed_jobs'))->count();

            return $this->row('Failed jobs', $failed === 0 ? 'None' : (string) $failed, $failed === 0 ? 'ok' : 'warning', $failed === 0 ? null : 'Run php artisan queue:failed to see why, then queue:retry all.');
        } catch (Throwable) {
            return $this->row('Failed jobs', 'Unavailable', 'warning');
        }
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function scheduler(): array
    {
        try {
            $timestamp = Cache::get(self::SCHEDULER_KEY);
        } catch (Throwable) {
            $timestamp = null;
        }

        if (! is_int($timestamp)) {
            return $this->row('Scheduler', 'No run recorded yet', 'warning', 'The host cron must run php artisan schedule:run every minute.');
        }

        $last = Carbon::createFromTimestamp($timestamp);
        $stale = $last->lt(now()->subMinutes(self::SCHEDULER_STALE_MINUTES));

        return $this->row(
            'Scheduler',
            'Last run '.$last->diffForHumans(),
            $stale ? 'warning' : 'ok',
            $stale ? 'It has stopped. Publishing, notifications and the queue depend on it; they also pause while maintenance mode is on.' : null,
        );
    }

    /**
     * NFR-BAK-01: the newest archive on the `backups` disk; older than 26 hours means last night's run did not finish.
     *
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function backup(): array
    {
        try {
            $disk = Storage::disk('backups');
            $newest = collect($disk->allFiles())
                ->filter(fn (string $path): bool => str_ends_with($path, '.zip'))
                ->map(fn (string $path): array => ['at' => $disk->lastModified($path), 'size' => $disk->size($path)])
                ->sortByDesc('at')
                ->first();
        } catch (Throwable) {
            return $this->row('Last backup', 'Unavailable', 'warning');
        }

        if ($newest === null) {
            return $this->row('Last backup', 'None yet', app()->isProduction() ? 'warning' : 'muted', 'The nightly backup runs at 03:00 (Asia/Dhaka). Run php artisan backup:run to make the first one.');
        }

        $at = Carbon::createFromTimestamp($newest['at']);
        $stale = $at->lt(now()->subHours(self::BACKUP_STALE_HOURS));

        return $this->row(
            'Last backup',
            $at->diffForHumans().', '.$this->bytes($newest['size']),
            $stale ? 'warning' : 'ok',
            $stale ? 'No new backup for more than a day. Check the mysqldump path (DB_DUMP_BINARY_PATH), the free disk space and that the scheduler runs.' : null,
        );
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function disk(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());

        if ($free === false || $total === false || $total <= 0) {
            return $this->row('Disk', 'Unavailable', 'muted');
        }

        $usedPercent = (int) round((1 - $free / $total) * 100);

        return $this->row('Disk', $this->bytes($free).' free of '.$this->bytes($total), $usedPercent >= 90 ? 'warning' : 'ok', $usedPercent >= 90 ? 'Less than 10% left. Old backups and media conversions are the usual cause.' : null);
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function errors(): array
    {
        try {
            $count = ErrorEvent::query()->where('last_seen_at', '>=', now()->subDay())->count();

            return $this->row('Errors, last 24 hours', $count === 0 ? 'None' : $count.' '.($count === 1 ? 'group' : 'groups'), $count === 0 ? 'ok' : 'warning');
        } catch (Throwable) {
            return $this->row('Errors, last 24 hours', 'Unavailable', 'muted');
        }
    }

    /**
     * @return array{label: string, value: string, status: string, hint: string|null}
     */
    private function row(string $label, string $value, string $status = 'muted', ?string $hint = null): array
    {
        return ['label' => $label, 'value' => $value, 'status' => $status, 'hint' => $hint];
    }

    private function bytes(float|int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $index = 0;
        $value = (float) $bytes;

        while ($value >= 1024 && $index < count($units) - 1) {
            $value /= 1024;
            $index++;
        }

        return round($value, $index === 0 ? 0 : 1).' '.$units[$index];
    }
}
