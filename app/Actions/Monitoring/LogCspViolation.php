<?php

namespace App\Actions\Monitoring;

use App\Models\ErrorEvent;
use Illuminate\Support\Facades\Log;

/**
 * NFR-SEC-13: records one Content-Security-Policy violation the browser reported. It becomes a grouped
 * row (source `csp`) in the admin Errors view, so the 7-day report-only trial can be reviewed there.
 * Query strings are dropped from every address; reports caused by browser extensions are ignored.
 */
final class LogCspViolation
{
    /** Schemes of blocked addresses that point at the visitor's own browser, not at the site. */
    private const array NOISE = ['chrome-extension', 'moz-extension', 'safari-extension', 'safari-web-extension', 'webkit-masked-url', 'resource', 'about', 'chrome', 'edge'];

    public function __construct(private readonly RecordErrorEvent $recordErrorEvent) {}

    /**
     * @param  array<string, mixed>  $report  the `csp-report` object (legacy keys) or the `body` of a `csp-violation` report
     */
    public function handle(array $report, ?string $userAgent): bool
    {
        $directive = $this->text($report, 'effective-directive', 'effectiveDirective') ?: $this->text($report, 'violated-directive', 'violatedDirective');
        $blocked = $this->address($this->text($report, 'blocked-uri', 'blockedURL'));
        $document = $this->address($this->text($report, 'document-uri', 'documentURL'));
        $source = $this->address($this->text($report, 'source-file', 'sourceFile'));

        if ($directive === '' || $this->isNoise($blocked) || $this->isNoise($source)) {
            return false;
        }

        $message = trim($directive.' blocked '.($blocked === '' ? 'inline code' : $blocked).($source === '' ? '' : ' (from '.$source.')'));

        Log::warning('CSP violation', ['message' => $message, 'url' => $document, 'disposition' => $report['disposition'] ?? null]);

        $this->recordErrorEvent->handle(ErrorEvent::CLIENT, 'csp', $message, url: $document === '' ? null : $document, userAgent: $userAgent);

        return true;
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function text(array $report, string ...$keys): string
    {
        foreach ($keys as $key) {
            if (isset($report[$key]) && is_string($report[$key])) {
                return mb_substr(trim($report[$key]), 0, 300);
            }
        }

        return '';
    }

    /** Without the query string and fragment (a token in a link must never reach the log). */
    private function address(string $value): string
    {
        return (string) strtok($value, '?#');
    }

    private function isNoise(string $address): bool
    {
        $scheme = strtolower((string) strstr($address, ':', true));

        return $scheme !== '' && in_array($scheme, self::NOISE, true);
    }
}
