<?php

namespace App\Actions\Maintenance;

use App\Actions\Activity\LogActivity;
use App\Actions\Cdn\PurgeCloudflare;
use App\Actions\Seo\GenerateSitemaps;
use App\Actions\Seo\TriggerSnapshotRender;
use App\Enums\CacheTask;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * CMS-CACHE-005: one cache job of the Maintenance screen. A rebuild that fails half way is
 * followed by a full clear, so the site never runs on a mix of old and new cache files.
 */
final class RunCacheTask
{
    public function __construct(
        private readonly LogActivity $logActivity,
        private readonly GenerateSitemaps $generateSitemaps,
        private readonly TriggerSnapshotRender $triggerSnapshotRender,
        private readonly PurgeCloudflare $purgeCloudflare,
    ) {}

    /**
     * @return array{ok: bool, message: string}
     */
    public function handle(User $actor, CacheTask $task): array
    {
        try {
            $result = match ($task) {
                CacheTask::Application => $this->clearApplication(),
                CacheTask::Rebuild => $this->rebuild(),
                CacheTask::Sitemaps => $this->sitemaps(),
                CacheTask::Snapshots => $this->triggerSnapshotRender->handle(),
                CacheTask::Cloudflare => $this->purgeCloudflare->handle(),
            };
        } catch (Throwable $exception) {
            report($exception);

            $result = ['ok' => false, 'message' => 'The job stopped: '.mb_substr($exception->getMessage(), 0, 200)];
        }

        $this->logActivity->handle('system', 'maintenance', $task->label().($result['ok'] ? '' : ' (failed)'), $actor, null, ['task' => $task->value]);

        return $result;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function clearApplication(): array
    {
        Artisan::call('cache:clear');

        return ['ok' => true, 'message' => 'Application cache cleared.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function sitemaps(): array
    {
        $urls = array_sum($this->generateSitemaps->handle());

        return ['ok' => true, 'message' => 'Sitemaps rebuilt: '.number_format($urls).' addresses.'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function rebuild(): array
    {
        Artisan::call('optimize:clear');

        try {
            Artisan::call('optimize');
        } catch (Throwable $exception) {
            Artisan::call('optimize:clear');

            return ['ok' => false, 'message' => 'Rebuild failed, so every cache was cleared instead: '.mb_substr($exception->getMessage(), 0, 200)];
        }

        return ['ok' => true, 'message' => 'Config, route, view and event caches rebuilt.'];
    }
}
