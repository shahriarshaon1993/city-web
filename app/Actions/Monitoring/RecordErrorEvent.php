<?php

namespace App\Actions\Monitoring;

use App\Models\ErrorEvent;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * SEO-ANA-006: groups an error with the ones before it (same channel, source, exception and
 * message once digits are masked) and counts it. The caller decides what is worth recording;
 * a failure here must never break the request, so the server hook wraps this in a try/catch.
 */
final class RecordErrorEvent
{
    public function handle(
        string $channel,
        string $source,
        string $message,
        ?string $exception = null,
        ?string $location = null,
        ?string $url = null,
        ?string $userAgent = null,
        ?string $trace = null,
    ): ErrorEvent {
        $message = mb_substr(trim($message) === '' ? 'Unknown error' : trim($message), 0, 500);
        $fingerprint = sha1(implode('|', [$channel, $source, $exception, $location, preg_replace('/\d+/', '#', $message)]));
        $now = now();

        $update = fn (ErrorEvent $event): ErrorEvent => tap($event, function (ErrorEvent $event) use ($now, $url, $userAgent): void {
            $event->forceFill([
                'occurrences' => $event->occurrences + 1,
                'last_seen_at' => $now,
                'url' => $url ?? $event->url,
                'user_agent' => $userAgent ?? $event->user_agent,
            ])->save();
        });

        $existing = ErrorEvent::query()->where('fingerprint', $fingerprint)->first();

        if ($existing !== null) {
            return $update($existing);
        }

        try {
            return ErrorEvent::query()->create([
                'fingerprint' => $fingerprint,
                'channel' => $channel,
                'source' => $source,
                'message' => $message,
                'exception' => $exception === null ? null : mb_substr($exception, 0, 190),
                'location' => $location === null ? null : mb_substr($location, 0, 255),
                'url' => $url === null ? null : mb_substr($url, 0, 500),
                'user_agent' => $userAgent === null ? null : mb_substr($userAgent, 0, 255),
                'trace' => $trace === null ? null : mb_substr($trace, 0, 4000),
                'occurrences' => 1,
                'first_seen_at' => $now,
                'last_seen_at' => $now,
            ]);
        } catch (UniqueConstraintViolationException) {
            // Two requests raised the same new error at once: the other one created the row.
            return $update(ErrorEvent::query()->where('fingerprint', $fingerprint)->firstOrFail());
        }
    }
}
