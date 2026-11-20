<?php

use App\Http\Middleware\AddNoindexHeader;
use App\Http\Middleware\ApplyRedirects;
use App\Http\Middleware\CountSnapshotMisses;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HttpCacheHeaders;
use App\Http\Middleware\NormalizeUrl;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackNotFound;
use App\Support\Errors\ErrorPage;
use App\Support\Errors\ServerErrorReporter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as FrameworkMaintenance;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\ExceptionResponse;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global: runs before routing, so 404s and redirects are covered too (SEO-TEC-002, SEO-TEC-010).
        // TrackNotFound sees every 404; the manager's redirects run before the URL is normalised, so `/Old/` takes one hop.
        // 19.4: SecurityHeaders first (HTTPS/host redirect, headers, CSP nonce); HttpCacheHeaders sees the final cookies.
        $middleware->append([SecurityHeaders::class, HttpCacheHeaders::class, AddNoindexHeader::class, TrackNotFound::class, ApplyRedirects::class, NormalizeUrl::class]);

        // `gc_consent` is written by the browser (cookie banner, NFR-PRIV-01) and read in plain text.
        // `laravel_maintenance` is the bypass cookie Laravel itself reads in plain form (ADM-SCR-18).
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'gc_consent', 'laravel_maintenance']);

        // ADM-SCR-18: the framework check plus the allowed addresses saved with the maintenance switch.
        $middleware->replace(FrameworkMaintenance::class, PreventRequestsDuringMaintenance::class);

        // SEO-ANA-006: error beacons carry no token; the endpoint only writes to the log.
        // `internal/snapshots` is a workflow, not a browser: it has no token but an HMAC signature (NFR-SEC-11).
        // `internal/csp-report` is the browser's violation beacon (NFR-SEC-13), without a token either.
        $middleware->preventRequestForgery(except: ['internal/client-errors', 'internal/snapshots', 'internal/csp-report']);

        // 10.2: signed-in users who open a guest page (login…) go to the admin home, not the public site.
        $middleware->redirectUsersTo(fn () => route('admin.dashboard'));
        $middleware->alias(['admin.can' => EnsureAdminPermission::class]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            EnsureUserIsActive::class,
            AddLinkHeadersForPreloadedAssets::class,
            CountSnapshotMisses::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // SEO-ANA-006: every reported exception also becomes a grouped row in the admin Errors view.
        $exceptions->report(ServerErrorReporter::report(...));

        // PG-26: branded 404/410/419/429/500/503 pages for public requests.
        Inertia::handleExceptionsUsing(fn (ExceptionResponse $response) => ErrorPage::render($response));
    })->create();
