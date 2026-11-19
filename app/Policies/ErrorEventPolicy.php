<?php

namespace App\Policies;

use App\Models\ErrorEvent;
use App\Models\User;

/**
 * ADM-SCR-19 Errors (DEC-73): visible to whoever holds a Maintenance permission (Admin and Super
 * Admin). Clearing an entry is log housekeeping, so the same people may do it.
 */
class ErrorEventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['maintenance.caches', 'maintenance.manage']);
    }

    public function delete(User $user, ErrorEvent $event): bool
    {
        return $this->viewAny($user);
    }
}
