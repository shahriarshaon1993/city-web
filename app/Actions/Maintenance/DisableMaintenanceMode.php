<?php

namespace App\Actions\Maintenance;

use App\Actions\Activity\LogActivity;
use App\Models\User;

/**
 * ADM-SCR-18: the site is open again.
 */
final class DisableMaintenanceMode
{
    public function __construct(private readonly LogActivity $logActivity) {}

    public function handle(User $actor): void
    {
        app()->maintenanceMode()->deactivate();

        $this->logActivity->handle('system', 'maintenance', 'Maintenance mode switched off', $actor);
    }
}
