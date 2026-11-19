<?php

namespace App\Actions\Monitoring;

use App\Models\ErrorEvent;
use Illuminate\Support\Facades\Log;

/**
 * Records a browser error (SEO-ANA-006, HERO-028): one grouped row for the admin "Errors" view
 * and one line in the daily log. The address loses its query string and fragment first, so a
 * token in a link never lands in the log.
 */
final class LogClientError
{
    public function __construct(private readonly RecordErrorEvent $recordErrorEvent) {}

    public function handle(string $source, string $message, ?string $url, ?string $userAgent): void
    {
        $url = $url === null ? null : (strtok($url, '?#') ?: null);

        Log::warning('Client error: '.$source, [
            'message' => $message,
            'url' => $url,
            'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
        ]);

        $this->recordErrorEvent->handle(ErrorEvent::CLIENT, $source, $message, url: $url, userAgent: $userAgent);
    }
}
