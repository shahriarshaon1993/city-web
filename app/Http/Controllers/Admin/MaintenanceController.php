<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Cdn\PurgeCloudflare;
use App\Actions\Maintenance\DisableMaintenanceMode;
use App\Actions\Maintenance\EnableMaintenanceMode;
use App\Actions\Maintenance\RunCacheTask;
use App\Enums\CacheTask;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EnableMaintenanceRequest;
use App\Http\Requests\Admin\RunCacheTaskRequest;
use App\Queries\Admin\SnapshotStatus;
use App\Queries\Admin\SystemStatus;
use App\Support\Settings\Settings;
use App\Support\Toasts\Toast;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * ADM-SCR-18 Maintenance: cache jobs (Admin and Super Admin), application info and the maintenance
 * switch (Super Admin only, spec/admin.md §10.2). Business logic lives in the Actions.
 */
class MaintenanceController extends Controller
{
    /**
     * "Purge Cloudflare" needs the connection of Settings → Cloudflare; without it the job is listed disabled (HELP-08).
     *
     * @return list<array{key: string, label: string, description: string, reason: string}>
     */
    private function unavailable(): array
    {
        if (PurgeCloudflare::configured()) {
            return [];
        }

        return [
            ['key' => 'cloudflare', 'label' => CacheTask::Cloudflare->label(), 'description' => CacheTask::Cloudflare->description(), 'reason' => 'Add the zone ID and API token under Settings → Cloudflare first.'],
        ];
    }

    public function index(Request $request, SystemStatus $status, SnapshotStatus $snapshots): Response
    {
        $canManage = $request->user()->can('maintenance.manage');

        return Inertia::render('admin/Maintenance', [
            'canManage' => $canManage,
            'tasks' => collect(CacheTask::cases())
                ->reject(fn (CacheTask $task): bool => $task === CacheTask::Cloudflare && ! PurgeCloudflare::configured())
                ->map(fn (CacheTask $task): array => [
                    'value' => $task->value,
                    'label' => $task->label(),
                    'description' => $task->description(),
                ])
                ->values()
                ->all(),
            'later' => $this->unavailable(),
            // SEO-REN-06 / SEO-REN-09: the misses of the last 24 hours with "Render now", and the coverage alert.
            'snapshots' => $snapshots->handle(),
            'canManageSeo' => $request->user()->can('seo.manage'),
            'application' => $canManage ? $status->application() : null,
            'data' => $canManage ? $status->data() : null,
            'mode' => $canManage ? $this->mode() : null,
            'breadcrumbs' => [
                ['title' => 'System', 'href' => null],
                ['title' => 'Maintenance', 'href' => null],
            ],
        ]);
    }

    public function runCacheTask(RunCacheTaskRequest $request, RunCacheTask $runCacheTask): RedirectResponse
    {
        $task = CacheTask::from($request->string('task')->toString());
        $result = $runCacheTask->handle($request->user(), $task);

        ($result['ok'] ? Toast::success($task->label().': done') : Toast::error($task->label().': failed'))
            ->description($result['message'])
            ->flash();

        return back();
    }

    public function enable(EnableMaintenanceRequest $request, EnableMaintenanceMode $enable): RedirectResponse
    {
        $secret = $request->string('secret')->toString();

        $enable->handle($request->user(), $request->string('message')->toString(), $request->integer('retry_minutes'), $secret);

        Toast::warning('Maintenance mode is on')
            ->description('Visitors see the maintenance page. You can keep working: this browser has the bypass cookie for 12 hours.')
            ->flash();

        // The admin who switches it on must not lock themselves out of the screen that switches it off.
        return back()->withCookie(MaintenanceModeBypassCookie::create($secret));
    }

    public function disable(Request $request, DisableMaintenanceMode $disable): RedirectResponse
    {
        abort_unless($request->user()->can('maintenance.manage'), 403);

        $disable->handle($request->user());

        Toast::success('Maintenance mode is off')->description('The site is open to visitors again.')->flash();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function mode(): array
    {
        $maintenance = app()->maintenanceMode();
        $active = $maintenance->active();
        $data = $active ? $this->downData() : [];
        $settings = Settings::group('maintenance');
        $secret = is_string($data['secret'] ?? null) ? $data['secret'] : null;

        return [
            'active' => $active,
            'message' => (string) ($settings['message'] ?? ''),
            'allowed_ips' => array_values((array) ($settings['allowed_ips'] ?? [])),
            'retry_choices' => array_map(fn (int $minutes): array => ['value' => $minutes, 'label' => $this->retryLabel($minutes)], SystemStatus::RETRY_CHOICES),
            'retry_minutes' => is_numeric($data['retry'] ?? null) ? (int) round($data['retry'] / 60) : 60,
            'secret' => $secret,
            'bypass_url' => $secret === null ? null : url('/'.$secret),
            'suggested_secret' => Str::lower(Str::random(10)).random_int(10, 99),
            'started_at' => is_string($data['started_at'] ?? null) ? $data['started_at'] : null,
            'started_by' => is_string($data['started_by'] ?? null) ? $data['started_by'] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function downData(): array
    {
        try {
            return app()->maintenanceMode()->data();
        } catch (\Throwable) {
            return [];
        }
    }

    private function retryLabel(int $minutes): string
    {
        return match (true) {
            $minutes < 60 => "{$minutes} minutes",
            $minutes === 60 => '1 hour',
            $minutes < 1440 => intdiv($minutes, 60).' hours',
            default => '1 day',
        };
    }
}
