<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * ADM-SCR-18: Laravel's maintenance check, plus the addresses from Settings → Maintenance that
 * still see the real site. The list is copied into the down file when the switch is turned on, so
 * the check needs no database (which may be the reason for the maintenance).
 */
class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle($request, Closure $next)
    {
        if ($this->app->maintenanceMode()->active() && $this->isAllowedAddress($request)) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }

    private function isAllowedAddress(Request $request): bool
    {
        try {
            $allowed = $this->app->maintenanceMode()->data()['allowed'] ?? [];
        } catch (\Throwable) {
            return false;
        }

        $ip = $request->ip();

        return is_array($allowed) && $allowed !== [] && $ip !== null && IpUtils::checkIp($ip, array_values($allowed));
    }
}
