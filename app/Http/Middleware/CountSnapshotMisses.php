<?php

namespace App\Http\Middleware;

use App\Actions\Seo\RecordSnapshotMiss;
use App\Support\Ssr\SnapshotGateway;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * SEO-REN-06: `SnapshotGateway` marks the address it could not serve a snapshot for; once the response
 * is out and turned out to be a normal page (200), the miss is counted. Error pages and redirects are
 * never counted, so a crawler guessing URLs cannot fill the table.
 */
class CountSnapshotMisses
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $url = $request->attributes->get(SnapshotGateway::MISS_ATTRIBUTE);

        if (! is_string($url) || $response->getStatusCode() !== 200) {
            return;
        }

        try {
            app(RecordSnapshotMiss::class)->handle($url);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
