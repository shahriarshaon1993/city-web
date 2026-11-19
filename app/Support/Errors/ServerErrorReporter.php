<?php

namespace App\Support\Errors;

use App\Actions\Monitoring\RecordErrorEvent;
use App\Models\ErrorEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * SEO-ANA-006: hooked into Laravel's exception reporting (bootstrap/app.php) so every exception
 * that reaches the log also lands, grouped, in the admin "Errors" view. Client-side mistakes
 * (4xx) are not errors of ours. A failure while recording (for example the database being the
 * very thing that is down) is swallowed: reporting must never raise a second error.
 */
final class ServerErrorReporter
{
    private static bool $reporting = false;

    private const int TRACE_LINES = 10;

    public static function report(Throwable $exception): void
    {
        if (self::$reporting || ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500)) {
            return;
        }

        self::$reporting = true;

        try {
            $request = app()->runningInConsole() ? null : request();

            app(RecordErrorEvent::class)->handle(
                channel: ErrorEvent::SERVER,
                source: $request === null ? 'console' : 'web',
                message: $exception->getMessage() === '' ? class_basename($exception) : $exception->getMessage(),
                exception: $exception::class,
                location: self::relative($exception->getFile()).':'.$exception->getLine(),
                url: $request?->url(),
                userAgent: $request?->userAgent(),
                trace: self::trace($exception),
            );
        } catch (Throwable) {
            // Nothing to do: the exception itself is still in the log file.
        } finally {
            self::$reporting = false;
        }
    }

    private static function trace(Throwable $exception): string
    {
        $lines = array_slice(explode("\n", $exception->getTraceAsString()), 0, self::TRACE_LINES);

        return self::relative(implode("\n", $lines));
    }

    /** Paths are shown from the project root, so the host's folder layout stays out of the screen. */
    private static function relative(string $text): string
    {
        return str_replace([base_path().DIRECTORY_SEPARATOR, base_path().'/'], '', $text);
    }
}
