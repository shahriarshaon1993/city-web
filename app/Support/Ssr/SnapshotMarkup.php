<?php

namespace App\Support\Ssr;

/**
 * The renderer uploads what Inertia's SSR server returns as `body`: the page object script followed by
 * `<div data-server-rendered="true" id="app">…</div>`. Only the inside of that element is kept; the
 * gateway wraps it with the page object of the request being served.
 */
final class SnapshotMarkup
{
    private const string OPEN = '<div data-server-rendered="true" id="app">';

    public static function extract(string $body): ?string
    {
        $start = strpos($body, self::OPEN);
        $end = strrpos($body, '</div>');

        if ($start === false || $end === false || $end <= $start) {
            return null;
        }

        $markup = substr($body, $start + strlen(self::OPEN), $end - $start - strlen(self::OPEN));

        return trim($markup) === '' ? null : $markup;
    }
}
