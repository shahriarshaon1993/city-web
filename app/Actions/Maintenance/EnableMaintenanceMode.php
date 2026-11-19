<?php

namespace App\Actions\Maintenance;

use App\Actions\Activity\LogActivity;
use App\Actions\Settings\UpdateSettings;
use App\Models\User;
use App\Support\Settings\Settings;
use App\Support\Settings\SettingsRegistry;

/**
 * ADM-SCR-18: switches the site off for visitors with a message, an expected return time and a
 * bypass secret. The message is the one on Settings → Maintenance (saved here so both agree); the
 * allowed IP addresses of that tab are copied into the down file, where the middleware reads
 * them without a database. SEO-TEC-007: the response is a 503 with `Retry-After`.
 */
final class EnableMaintenanceMode
{
    public function __construct(
        private readonly LogActivity $logActivity,
        private readonly UpdateSettings $updateSettings,
    ) {}

    /**
     * @param  int  $retryMinutes  the expected duration, sent as `Retry-After`
     */
    public function handle(User $actor, string $message, int $retryMinutes, string $secret): void
    {
        $group = SettingsRegistry::find('maintenance');
        $current = Settings::group('maintenance');

        if ($group !== null) {
            $this->updateSettings->handle($actor, $group, [
                'message' => $message,
                'allowed_ips' => $current['allowed_ips'] ?? [],
            ]);
        }

        app()->maintenanceMode()->activate([
            'except' => [],
            'redirect' => null,
            'retry' => $retryMinutes * 60,
            'refresh' => null,
            'secret' => $secret,
            'status' => 503,
            'template' => null,
            'allowed' => array_values(array_filter((array) ($current['allowed_ips'] ?? []), is_string(...))),
            'started_at' => now()->toIso8601String(),
            'started_by' => $actor->name,
        ]);

        $this->logActivity->handle('system', 'maintenance', 'Maintenance mode switched on', $actor, null, [
            'retry_minutes' => $retryMinutes,
        ]);
    }
}
