<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * `/internal/csrf` (CMS-CACHE-004): anonymous public pages are served without a session or XSRF cookie so
 * a CDN can keep them. A browser that is about to use a form asks here once; the response itself carries
 * the cookies the web middleware adds, which is all this action does.
 */
class CsrfCookieController extends Controller
{
    public function __invoke(): Response
    {
        return response()->noContent();
    }
}
