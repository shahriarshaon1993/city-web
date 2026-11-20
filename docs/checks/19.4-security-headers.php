<?php

/**
 * Phase 19.4 check: security headers and the nonce CSP (NFR-SEC-13), HTTPS / host redirects (SEO-TEC-006),
 * the cache headers of public HTML (CMS-CACHE-004), the CSP report endpoint, the CSRF cookie endpoint and the
 * Cloudflare purge (faked). Requests go through the real HTTP kernel; everything runs inside a transaction
 * that is rolled back. Needs the demo data (`php artisan db:seed`). The CDN part and securityheaders.com are in
 * the card's manual Test.
 * Run: php artisan tinker --execute "require 'docs/checks/19.4-security-headers.php';"
 */

use App\Actions\Cdn\PurgeCloudflare;
use App\Actions\Cdn\RequestCdnPurge;
use App\Jobs\PurgeCloudflareCache;
use App\Models\ErrorEvent;
use App\Models\Setting;
use App\Models\User;
use App\Support\Settings\Settings;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Vite;

$say = function (string $label, mixed $got, mixed $expect): void {
    echo ($got === $expect ? 'ok   ' : 'FAIL ').$label.': '.json_encode($got).($got === $expect ? '' : ' (expect '.json_encode($expect).')')."\n";
};
$yes = fn (string $label, bool $got) => $say($label, $got, true);

$send = function (string $method, string $uri, array $headers = [], array $cookies = [], ?string $body = null) {
    $request = Request::create($uri, $method, [], $cookies, [], ['HTTP_HOST' => parse_url($uri, PHP_URL_HOST), 'HTTPS' => str_starts_with($uri, 'https') ? 'on' : 'off'], $body);

    foreach ($headers as $name => $value) {
        $request->headers->set($name, $value);
    }

    $response = app(Kernel::class)->handle($request);

    return $response;
};
$cookieNames = fn ($response): array => array_map(fn ($cookie) => $cookie->getName(), $response->headers->getCookies());

// A leftover public/hot (a dev server that is not running) would switch the policy off.
Vite::useHotFile(storage_path('framework/no-vite-hot'));
config(['security.csp_mode' => 'report-only', 'security.force_https' => false, 'security.canonical_host' => null, 'security.hsts_max_age' => 86400]);
$host = 'https://'.parse_url((string) config('app.url'), PHP_URL_HOST);
$sessionCookie = (string) config('session.cookie');

DB::beginTransaction();

try {
    echo "-- 1. fixed headers and the CSP (NFR-SEC-13)\n";
    $home = $send('GET', $host.'/');
    $say('home status', $home->getStatusCode(), 200);
    $say('nosniff', $home->headers->get('X-Content-Type-Options'), 'nosniff');
    $say('referrer policy', $home->headers->get('Referrer-Policy'), 'strict-origin-when-cross-origin');
    $say('permissions policy', $home->headers->get('Permissions-Policy'), 'camera=(), microphone=(), geolocation=()');
    $say('frame options', $home->headers->get('X-Frame-Options'), 'SAMEORIGIN');
    $say('HSTS on https', $home->headers->get('Strict-Transport-Security'), 'max-age=86400; includeSubDomains');
    $say('no enforcing CSP in report-only mode', $home->headers->has('Content-Security-Policy'), false);
    $csp = (string) $home->headers->get('Content-Security-Policy-Report-Only');
    $yes('CSP present', $csp !== '');
    preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $m);
    $nonce = $m[1] ?? '';
    $yes('nonce in the header', $nonce !== '');
    $yes('the page tags carry the same nonce', substr_count((string) $home->getContent(), 'nonce="'.$nonce.'"') >= 2);
    $yes('script-src has no unsafe-inline', ! str_contains(explode('; ', explode('script-src ', $csp)[1] ?? '')[0], "'unsafe-inline'"));
    $yes('report-uri', str_contains($csp, 'report-uri /internal/csp-report'));
    $yes('upgrade-insecure-requests on https', str_contains($csp, 'upgrade-insecure-requests'));
    $yes('GTM + Turnstile allowed', str_contains($csp, 'https://www.googletagmanager.com') && str_contains($csp, 'https://challenges.cloudflare.com'));

    $second = $send('GET', $host.'/');
    preg_match("/'nonce-([A-Za-z0-9]+)'/", (string) $second->headers->get('Content-Security-Policy-Report-Only'), $m2);
    $yes('a new nonce for every response', ($m2[1] ?? '') !== '' && $m2[1] !== $nonce);

    config(['security.csp_mode' => 'enforce']);
    $enforced = $send('GET', $host.'/');
    $yes('enforce mode sends the enforcing header', $enforced->headers->has('Content-Security-Policy') && ! $enforced->headers->has('Content-Security-Policy-Report-Only'));
    config(['security.csp_mode' => 'off']);
    $off = $send('GET', $host.'/');
    $yes('off mode sends no CSP', ! $off->headers->has('Content-Security-Policy') && ! $off->headers->has('Content-Security-Policy-Report-Only'));
    config(['security.csp_mode' => 'report-only']);

    $plain = $send('GET', 'http://'.parse_url($host, PHP_URL_HOST).'/');
    $yes('no HSTS on plain http', ! $plain->headers->has('Strict-Transport-Security'));

    echo "-- 2. https and host redirects (SEO-TEC-006)\n";
    config(['security.force_https' => true]);
    $redirect = $send('GET', 'http://'.parse_url($host, PHP_URL_HOST).'/projects?area[]=x');
    $say('http -> https status', $redirect->getStatusCode(), 301);
    $say('http -> https target', $redirect->headers->get('Location'), $host.'/projects?area[]=x');
    $say('https is not redirected', $send('GET', $host.'/')->getStatusCode(), 200);
    $say('a form post is not redirected', $send('POST', 'http://'.parse_url($host, PHP_URL_HOST).'/internal/csrf')->getStatusCode() === 301, false);
    config(['security.force_https' => false, 'security.canonical_host' => 'canonical.test']);
    $www = $send('GET', 'https://www.canonical.test/about');
    $say('www -> apex', [$www->getStatusCode(), $www->headers->get('Location')], [301, 'https://canonical.test/about']);
    $say('the canonical host itself is served', $send('GET', 'https://canonical.test/')->getStatusCode(), 200);
    config(['security.canonical_host' => null]);

    echo "-- 3. HTTP caching of HTML (CMS-CACHE-004)\n";
    // Symfony prints the directives in alphabetical order.
    $public = 'max-age=0, public, s-maxage=300, stale-while-revalidate=600';
    $anon = $send('GET', $host.'/');
    $say('anonymous home is cacheable', $anon->headers->get('Cache-Control'), $public);
    $say('and carries no cookie', $cookieNames($anon), []);
    $say('a content page too', $send('GET', $host.'/about')->headers->get('Cache-Control'), $public);
    $say('with a session cookie: not public', str_contains((string) $send('GET', $host.'/', [], [$sessionCookie => 'abc'])->headers->get('Cache-Control'), 'public'), false);
    $say('with a consent cookie: not public', str_contains((string) $send('GET', $host.'/', [], ['gc_consent' => '{}'])->headers->get('Cache-Control'), 'public'), false);
    $inertia = $send('GET', $host.'/', ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest']);
    $say('an Inertia visit (JSON) is no-store', $inertia->headers->get('Cache-Control'), 'no-store, private');
    $say('the admin sign-in is no-store', $send('GET', $host.'/admin/login')->headers->get('Cache-Control'), 'no-store, private');
    $say('search is no-store', $send('GET', $host.'/search?q=lake')->headers->get('Cache-Control'), 'no-store, private');
    $say('a 404 is not public', str_contains((string) $send('GET', $host.'/no-such-page-19-4')->headers->get('Cache-Control'), 'public'), false);
    $say('a redirect keeps the default', str_contains((string) $send('GET', $host.'/About/')->headers->get('Cache-Control'), 'public'), false);
    $user = User::query()->first();

    if ($user !== null) {
        auth()->login($user);
        $say('a signed-in visitor never gets a cacheable page', str_contains((string) $send('GET', $host.'/')->headers->get('Cache-Control'), 'public'), false);
        auth()->logout();
    }

    echo "-- 4. /internal/csrf and /internal/csp-report\n";
    $csrf = $send('GET', $host.'/internal/csrf');
    $say('csrf status', $csrf->getStatusCode(), 204);
    $say('csrf is no-store', $csrf->headers->get('Cache-Control'), 'no-store, private');
    $yes('csrf sets the XSRF cookie', in_array('XSRF-TOKEN', $cookieNames($csrf), true));

    ErrorEvent::query()->where('source', 'csp')->delete();
    $legacy = json_encode(['csp-report' => ['document-uri' => $host.'/projects?token=secret', 'effective-directive' => 'script-src-elem', 'blocked-uri' => 'https://evil.test/x.js?a=1', 'disposition' => 'report']]);
    $report = $send('POST', $host.'/internal/csp-report', ['Content-Type' => 'application/csp-report'], [], $legacy);
    $say('report status', $report->getStatusCode(), 204);
    $say('report sets no cookie', $cookieNames($report), []);
    $event = ErrorEvent::query()->where('source', 'csp')->first();
    $say('grouped in the Errors view', $event?->message, 'script-src-elem blocked https://evil.test/x.js');
    $say('query string dropped from the page', $event?->url, $host.'/projects');
    $send('POST', $host.'/internal/csp-report', ['Content-Type' => 'application/csp-report'], [], $legacy);
    $say('the same violation is counted, not repeated', [ErrorEvent::query()->where('source', 'csp')->count(), (int) $event?->fresh()->occurrences], [1, 2]);
    $modern = json_encode([['type' => 'csp-violation', 'body' => ['documentURL' => $host.'/', 'effectiveDirective' => 'img-src', 'blockedURL' => 'https://img.test/a.png']]]);
    $send('POST', $host.'/internal/csp-report', ['Content-Type' => 'application/reports+json'], [], $modern);
    $yes('Reporting API format accepted', ErrorEvent::query()->where('source', 'csp')->where('message', 'img-src blocked https://img.test/a.png')->exists());
    $send('POST', $host.'/internal/csp-report', [], [], json_encode(['csp-report' => ['effective-directive' => 'script-src-elem', 'blocked-uri' => 'chrome-extension://abc/inject.js']]));
    $say('browser-extension noise ignored', ErrorEvent::query()->where('source', 'csp')->where('message', 'like', '%chrome-extension%')->count(), 0);
    $say('a large body is refused', $send('POST', $host.'/internal/csp-report', [], [], str_repeat('x', 20000))->getStatusCode(), 413);

    echo "-- 5. Cloudflare purge (CMS-CACHE-004, faked)\n";
    Queue::fake();
    $say('not configured', PurgeCloudflare::configured(), false);
    app(RequestCdnPurge::class)->handle(['/projects/x']);
    Queue::assertNothingPushed();
    echo "ok   nothing queued while Cloudflare is not connected\n";

    Setting::query()->create(['group' => 'cloudflare', 'key' => 'zone_id', 'value' => str_repeat('a', 32), 'is_secret' => false]);
    Setting::query()->create(['group' => 'cloudflare', 'key' => 'api_token', 'value' => Crypt::encryptString('token-123'), 'is_secret' => true]);
    Settings::bump();
    Settings::flushMemo();
    $yes('configured', PurgeCloudflare::configured());
    app(RequestCdnPurge::class)->handle(['/projects/x']);
    Queue::assertPushed(PurgeCloudflareCache::class, fn ($job) => $job->paths === ['/projects/x']);
    echo "ok   a change queues one purge job\n";

    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true], 200)]);
    $result = app(PurgeCloudflare::class)->handle(['/projects/x', '/']);
    $say('purge result', $result['ok'], true);
    Http::assertSent(fn ($request) => str_contains($request->url(), '/zones/'.str_repeat('a', 32).'/purge_cache')
        && $request->hasHeader('Authorization', 'Bearer token-123')
        && $request['files'] === [rtrim((string) config('app.url'), '/').'/projects/x', rtrim((string) config('app.url'), '/').'/']);
    echo "ok   the API got the absolute URLs and the bearer token\n";

    Http::swap(new Factory);
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true], 200)]);
    app(PurgeCloudflare::class)->handle(array_map(fn (int $i): string => "/p/{$i}", range(1, 120)));
    Http::assertSent(fn ($request) => ($request['purge_everything'] ?? false) === true);
    echo "ok   more than 90 addresses purge everything\n";

    Http::swap(new Factory);
    Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['message' => 'Invalid token']]], 403)]);
    $failed = app(PurgeCloudflare::class)->handle(null);
    $say('a refused purge reports why', [$failed['ok'], $failed['message']], [false, 'Cloudflare refused the purge: Invalid token']);
} finally {
    DB::rollBack();
    Settings::flushMemo();
}
