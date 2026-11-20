<?php

namespace App\Http\Middleware;

use App\Support\Security\ContentSecurityPolicy;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * NFR-SEC-13, SEO-TEC-006: HTTPS and host redirects (one 301), the fixed security headers on every
 * response, HSTS on HTTPS responses, and the Content-Security-Policy on HTML. The nonce is created
 * before the page renders so `@vite`, the inline scripts and the custom tags can carry it. The policy
 * starts in report-only mode (`CSP_MODE`); violations arrive at `/internal/csp-report`.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $redirect = $this->redirectTarget($request);

        if ($redirect !== null) {
            return redirect()->to($redirect, 301);
        }

        $mode = $this->cspMode();

        if ($mode !== 'off') {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        $maxAge = (int) config('security.hsts_max_age');

        if ($request->isSecure() && $maxAge > 0) {
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}; includeSubDomains");
        }

        $nonce = Vite::cspNonce();

        if ($mode !== 'off' && $nonce !== null && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $header = $mode === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only';

            $response->headers->set($header, ContentSecurityPolicy::build($nonce, $request->isSecure()));
        }

        return $response;
    }

    /**
     * `enforce`, `report-only` or `off`; a running Vite dev server always means `off`.
     */
    private function cspMode(): string
    {
        $mode = (string) config('security.csp_mode');

        if (! in_array($mode, ['enforce', 'report-only'], true) || Vite::isRunningHot()) {
            return 'off';
        }

        return $mode;
    }

    /**
     * The absolute address to send a visitor to, or null when the request already is on the right scheme and host.
     */
    private function redirectTarget(Request $request): ?string
    {
        if (! $request->isMethodSafe() || $request->is('up')) {
            return null;
        }

        $host = $request->getHost();
        $canonical = (string) config('security.canonical_host');
        $targetHost = $host;

        if ($canonical !== '' && $host !== $canonical && ($host === 'www.'.$canonical || 'www.'.$host === $canonical)) {
            $targetHost = $canonical;
        }

        $forceHttps = config('security.force_https') ?? app()->isProduction();
        $needsHttps = filter_var($forceHttps, FILTER_VALIDATE_BOOLEAN) && ! $request->isSecure();

        if ($targetHost === $host && ! $needsHttps) {
            return null;
        }

        return ($needsHttps || $request->isSecure() ? 'https' : 'http').'://'.$targetHost.$request->getRequestUri();
    }
}
