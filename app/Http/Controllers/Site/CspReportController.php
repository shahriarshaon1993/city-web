<?php

namespace App\Http\Controllers\Site;

use App\Actions\Monitoring\LogCspViolation;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * `/internal/csp-report` (NFR-SEC-13): the browser's violation beacon. It accepts the legacy
 * `application/csp-report` body (`{"csp-report": {...}}`) and the Reporting API list
 * (`[{"type": "csp-violation", "body": {...}}]`). No session, no token, 120/min/IP, small bodies only.
 */
class CspReportController extends Controller
{
    private const int MAX_BYTES = 16384;

    public function __invoke(Request $request, LogCspViolation $logCspViolation): Response
    {
        $raw = (string) $request->getContent();

        if (strlen($raw) > self::MAX_BYTES) {
            return response()->noContent(413);
        }

        $decoded = json_decode($raw, true);

        foreach ($this->reports(is_array($decoded) ? $decoded : []) as $report) {
            $logCspViolation->handle($report, $request->userAgent());
        }

        return response()->noContent();
    }

    /**
     * @param  array<mixed>  $decoded
     * @return list<array<string, mixed>>
     */
    private function reports(array $decoded): array
    {
        if (is_array($decoded['csp-report'] ?? null)) {
            return [$decoded['csp-report']];
        }

        $reports = [];

        foreach (array_slice($decoded, 0, 10) as $item) {
            if (is_array($item) && ($item['type'] ?? null) === 'csp-violation' && is_array($item['body'] ?? null)) {
                $reports[] = $item['body'];
            }
        }

        return $reports;
    }
}
