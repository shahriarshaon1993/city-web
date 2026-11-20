<?php

namespace App\Support\Settings;

/**
 * Read side of Settings → Page copy (`PageCopyGroups`): the prose of the catalogue, news, careers, FAQ,
 * search, shortlist and newsletter pages. A key nobody edited returns the registry default, so the site
 * reads the same as before. `{tokens}` are replaced by the pages that use them, not here.
 */
final class PageCopy
{
    public const string GROUP = 'page_copy';

    public static function get(string $key): string
    {
        return (string) Settings::get(self::GROUP, $key, '');
    }

    /** An optional text: null when it is empty. */
    public static function optional(string $key): ?string
    {
        $value = trim(self::get($key));

        return $value === '' ? null : $value;
    }
}
