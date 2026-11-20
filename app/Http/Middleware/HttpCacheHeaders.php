<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * CMS-CACHE-004 / SEO-PERF-010: HTTP caching of HTML for a shared cache (Cloudflare).
 *
 * A public page is cacheable only for an anonymous visitor: no session cookie, no `gc_consent` cookie
 * (the server reads it into the page), no signed-in user, no Inertia visit (JSON for the same address).
 * Its answer then carries `public, max-age=0, s-maxage=300, stale-while-revalidate=600` and no
 * session or XSRF cookie, because a cookie would stop the CDN from keeping it (and would hand one
 * visitor's session to the next). The browser asks for the CSRF cookie when a form is first used
 * (`/internal/csrf`). The admin, writes, JSON and signed-in visitors get `private, no-store`; a
 * controller that sets its own Cache-Control (preview, feeds, files) keeps it.
 */
class HttpCacheHeaders
{
    /** Cookies the framework adds to every response; the only ones that may be dropped to make a page cacheable. */
    private const array DROPPABLE = ['XSRF-TOKEN'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Redirects keep Laravel's default; they carry no page.
        if ($response->isRedirection() || $this->hasOwnCacheControl($response)) {
            return $response;
        }

        if ($this->mustStayPrivate($request)) {
            $response->headers->set('Cache-Control', 'private, no-store');

            return $response;
        }

        if ($this->isAnonymousPublicPage($request, $response)) {
            $this->makeCacheable($response);
        }

        return $response;
    }

    /**
     * A controller that chose its own header (anything but Laravel's untouched default).
     */
    private function hasOwnCacheControl(Response $response): bool
    {
        // Symfony reports `no-cache, private` for a response that never set the header.
        return ! in_array((string) $response->headers->get('Cache-Control'), ['', 'no-cache, private'], true);
    }

    private function mustStayPrivate(Request $request): bool
    {
        return ! $request->isMethodCacheable()
            || $request->headers->has('X-Inertia')
            || $request->expectsJson()
            || $this->isNeverCached($request)
            || $request->user() !== null;
    }

    private function isNeverCached(Request $request): bool
    {
        foreach ((array) config('security.never_cache') as $prefix) {
            if ($request->is($prefix, $prefix.'/*')) {
                return true;
            }
        }

        return false;
    }

    private function isAnonymousPublicPage(Request $request, Response $response): bool
    {
        return $response->getStatusCode() === 200
            && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            && ! $request->attributes->has('preview')
            && ! $request->cookies->has((string) config('session.cookie'))
            && ! $request->cookies->has('gc_consent')
            && $this->onlyDroppableCookies($response);
    }

    private function onlyDroppableCookies(Response $response): bool
    {
        $droppable = [...self::DROPPABLE, (string) config('session.cookie')];

        foreach ($response->headers->getCookies() as $cookie) {
            if (! in_array($cookie->getName(), $droppable, true)) {
                return false;
            }
        }

        return true;
    }

    private function makeCacheable(Response $response): void
    {
        foreach ($response->headers->getCookies() as $cookie) {
            $response->headers->removeCookie($cookie->getName(), $cookie->getPath(), $cookie->getDomain());
        }

        $response->headers->set('Cache-Control', sprintf(
            'public, max-age=0, s-maxage=%d, stale-while-revalidate=%d',
            (int) config('security.cache.s_maxage'),
            (int) config('security.cache.stale_while_revalidate'),
        ));
    }
}
