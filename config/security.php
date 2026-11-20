<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Security headers, CSP, HTTP caching (19.4, NFR-SEC-13, CMS-CACHE-004)
    |--------------------------------------------------------------------------
    */

    // `report-only` (the first 7 days, violations go to Admin → Errors), `enforce`, or `off`.
    // A running Vite dev server always turns the policy off: its origin is not part of it.
    'csp_mode' => env('CSP_MODE', 'report-only'),

    // SEO-TEC-006: 2-week trial at 86400, then 31536000. Sent only on HTTPS responses; 0 = no header.
    'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 86400),

    // 301 from http to https. `null` = on in production only. Needs the proxy settings below behind Cloudflare.
    'force_https' => env('SECURITY_FORCE_HTTPS'),

    // Optional (DEC-17): the one host the site lives on, e.g. "gemconcity.com". `www.` + this host
    // (or the reverse) answers with a 301 to it. Empty = no host redirect.
    'canonical_host' => env('SECURITY_CANONICAL_HOST'),

    // Cloudflare (and most hosts' load balancers) send X-Forwarded-*; without this `https` looks like `http`.
    // "*" or a comma-separated list of proxy addresses; empty = trust none.
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // CMS-CACHE-004: `public, max-age=0, s-maxage=…, stale-while-revalidate=…` on anonymous public HTML.
    'cache' => [
        's_maxage' => (int) env('HTML_CACHE_S_MAXAGE', 300),
        'stale_while_revalidate' => (int) env('HTML_CACHE_SWR', 600),
    ],

    // Paths (prefix, no slash) that are never cacheable by a shared cache.
    'never_cache' => ['admin', 'preview', 'internal', 'thank-you', 'newsletter', 'search', 'styleguide', 'up'],

    // Cloudflare's purge-by-URL accepts 30 addresses per call on the free plan.
    'cloudflare' => [
        'files_per_call' => 30,
        'max_files' => 90,
    ],
];
