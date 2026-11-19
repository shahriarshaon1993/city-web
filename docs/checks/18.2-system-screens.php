<?php

/**
 * Phase 18.2 check: error grouping, Errors + Maintenance + palette screens per role, maintenance
 * mode (503 + Retry-After, bypass secret, allowed IP). DB writes are rolled back; the down file is
 * removed again. Needs `php artisan db:seed` first (one user per role).
 * Run: php artisan tinker --execute "require 'docs/checks/18.2-system-screens.php';"
 */

use App\Actions\Maintenance\DisableMaintenanceMode;
use App\Actions\Maintenance\EnableMaintenanceMode;
use App\Actions\Monitoring\LogClientError;
use App\Models\ErrorEvent;
use App\Models\User;
use App\Support\Auth\SystemRole;
use App\Support\Errors\ServerErrorReporter;
use Illuminate\Foundation\Http\MaintenanceModeBypassCookie;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};
$as = fn (SystemRole $role) => User::query()->where('email', str($role->value)->slug().'@gemcon.test')->firstOrFail();
$get = function (?User $user, string $uri, array $server = [], array $cookies = []) {
    $user === null ? Auth::guard('web')->forgetUser() : Auth::guard('web')->setUser($user);

    return app()->handle(Request::create($uri, 'GET', [], $cookies, [], $server));
};

$super = $as(SystemRole::SuperAdmin);
$admin = $as(SystemRole::Admin);
$editor = $as(SystemRole::ContentEditor);

DB::beginTransaction();

try {
    ErrorEvent::query()->delete();

    // Grouping: digits are masked, a query string is dropped, 4xx is not an error.
    $log = app(LogClientError::class);
    $log->handle('window-error', 'x is undefined (app.js:12)', 'https://x.test/a?token=1#h', 'UA');
    $log->handle('window-error', 'x is undefined (app.js:99)', 'https://x.test/b', 'UA');
    $say('client errors group into one row', ErrorEvent::count(), 1);
    $say('occurrences', ErrorEvent::first()->occurrences, 2);
    $say('url without query', ErrorEvent::first()->url, 'https://x.test/b');
    foreach ([42, 77] as $n) {
        // One line raises both, so they share a location and group once the digits are masked.
        ServerErrorReporter::report(new RuntimeException("Boom {$n}"));
    }
    ServerErrorReporter::report(new NotFoundHttpException('missing'));
    $say('server errors group, 404 ignored', ErrorEvent::count(), 2);

    // Screens per role.
    $say('Super Admin /admin/errors', $get($super, '/admin/errors')->getStatusCode(), 200);
    $say('Admin /admin/errors', $get($admin, '/admin/errors')->getStatusCode(), 200);
    $say('Content Editor /admin/errors', $get($editor, '/admin/errors')->getStatusCode(), 403);
    $say('Super Admin /admin/maintenance', $get($super, '/admin/maintenance')->getStatusCode(), 200);
    $say('Admin /admin/maintenance', $get($admin, '/admin/maintenance')->getStatusCode(), 200);
    $say('Content Editor /admin/maintenance', $get($editor, '/admin/maintenance')->getStatusCode(), 403);

    // Palette: JSON, permission-gated.
    $json = fn (User $u, string $q) => json_decode($get($u, '/admin/search?q='.urlencode($q))->getContent(), true)['groups'];
    $keys = fn (array $groups) => array_column($groups, 'key');
    $say('palette idle groups (super)', $keys($json($super, '')), ['actions', 'screens']);
    $say('"enquiries" finds Leads', $json($super, 'enquiries')[0]['items'][0]['title'] ?? null, 'Leads');
    $say('editor cannot find the maintenance screen', in_array('maintenance', array_column($json($editor, 'maintenance')[0]['items'] ?? [], 'title'), true), false);

    // Maintenance mode.
    app(EnableMaintenanceMode::class)->handle($super, 'Back soon.', 30, 'sesame2468x');
    $say('guest gets 503', $get(null, '/')->getStatusCode(), 503);
    $say('Retry-After 1800', $get(null, '/')->headers->get('Retry-After'), '1800');
    $say('secret path sets the bypass cookie', $get(null, '/sesame2468x')->headers->getCookies()[0]->getName(), 'laravel_maintenance');
    $cookie = MaintenanceModeBypassCookie::create('sesame2468x');
    $say('cookie bearer sees the site', $get(null, '/', [], [$cookie->getName() => $cookie->getValue()])->getStatusCode(), 200);
    $say('allowed IP sees the site', (function () {
        $data = app()->maintenanceMode()->data();
        app()->maintenanceMode()->activate([...$data, 'allowed' => ['203.0.113.9']]);

        return app()->handle(Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '203.0.113.9']))->getStatusCode();
    })(), 200);
} finally {
    app(DisableMaintenanceMode::class)->handle($super);
    DB::rollBack();
    $say('maintenance is off again', app()->maintenanceMode()->active(), false);
}
