<?php

namespace App\Support\Ssr;

/**
 * The key of a snapshot: the page's path and query, without tracking parameters (`utm_*`, `gclid`,
 * `fbclid`, `msclkid` pass through every redirect, DEC-52, and do not change the page) and without a
 * fragment. The props hash still decides whether a snapshot may be served.
 */
final class SnapshotUrl
{
    public const int MAX_LENGTH = 500;

    public static function normalise(string $url): ?string
    {
        $parts = parse_url($url);

        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || ! isset($parts['path']) || ! str_starts_with($parts['path'], '/') || str_starts_with($parts['path'], '//')) {
            return null;
        }

        $query = [];

        parse_str($parts['query'] ?? '', $query);

        foreach (array_keys($query) as $key) {
            if (str_starts_with((string) $key, 'utm_') || in_array($key, ['gclid', 'fbclid', 'msclkid'], true)) {
                unset($query[$key]);
            }
        }

        $normalised = $parts['path'].($query === [] ? '' : '?'.http_build_query($query));

        return strlen($normalised) <= self::MAX_LENGTH ? $normalised : null;
    }

    public static function hash(string $normalisedUrl): string
    {
        return hash('sha256', $normalisedUrl);
    }
}
