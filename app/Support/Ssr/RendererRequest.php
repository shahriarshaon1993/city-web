<?php

namespace App\Support\Ssr;

use Illuminate\Http\Request;

/**
 * SEO-REN-02: the GitHub renderer (and the coverage check) ask for pages with `X-Snapshot-Token: {secret}`.
 * Such a request is housekeeping, not a visitor: it is not logged as a 404 and never counts as a miss.
 * The token opens nothing else (the page data it fetches is public).
 */
final class RendererRequest
{
    public const string HEADER = 'X-Snapshot-Token';

    public static function matches(Request $request): bool
    {
        $token = config('snapshots.token');
        $sent = $request->header(self::HEADER);

        return is_string($token) && $token !== '' && is_string($sent) && hash_equals($token, $sent);
    }
}
