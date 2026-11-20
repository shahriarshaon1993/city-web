<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * SEO-REN-05 / NFR-SEC-07: the upload endpoint answers only a request signed with the shared secret:
 * `X-Snapshot-Signature` = hex HMAC-SHA256 of `{X-Snapshot-Timestamp}.{raw body}`, with a timestamp no
 * more than 300 seconds old. A bad or missing signature is a 401 and nothing is stored (AC-REN-03).
 */
class VerifySnapshotSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = config('snapshots.hmac_secret');

        if (! is_string($secret) || $secret === '') {
            return $this->refuse('The snapshot pipeline is not set up.');
        }

        if ((int) $request->header('Content-Length', '0') > (int) config('snapshots.max_request_bytes')) {
            return response()->json(['message' => 'The upload is too large.'], 413);
        }

        $timestamp = (string) $request->header('X-Snapshot-Timestamp', '');
        $signature = strtolower((string) $request->header('X-Snapshot-Signature', ''));

        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) > (int) config('snapshots.timestamp_tolerance_seconds')) {
            return $this->refuse('The timestamp is missing or too old.');
        }

        if (! hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature)) {
            return $this->refuse('The signature is not valid.');
        }

        return $next($request);
    }

    private function refuse(string $message): Response
    {
        return response()->json(['message' => $message], 401);
    }
}
