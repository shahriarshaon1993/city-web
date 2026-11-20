<?php

namespace App\Support\Security;

use App\Support\Settings\ScriptSnippet;
use App\Support\Settings\Settings;
use Throwable;

/**
 * NFR-SEC-13: the Content-Security-Policy string for one response. Inline scripts and styles run only
 * with the response's nonce; third parties are limited to the hosts the site really uses (Tag Manager,
 * Turnstile, the video and map embeds, OpenStreetMap tiles). Hosts of the tags an admin added under
 * Settings → Scripts (already limited to `ScriptSnippet::HOSTS`) join script, connect and image sources.
 */
final class ContentSecurityPolicy
{
    public const string REPORT_PATH = '/internal/csp-report';

    private const array SCRIPT = [
        'https://www.googletagmanager.com',
        'https://challenges.cloudflare.com',
    ];

    private const array FRAME = [
        'https://www.youtube-nocookie.com',
        'https://maps.google.com',
        'https://www.google.com',
        'https://challenges.cloudflare.com',
        'https://my.matterport.com',
        'https://kuula.co',
    ];

    private const array IMG = [
        'https://tile.openstreetmap.org',
        'https://*.tile.openstreetmap.org',
        'https://i.ytimg.com',
        'https://www.googletagmanager.com',
    ];

    private const array CONNECT = [
        'https://www.google-analytics.com',
        'https://*.analytics.google.com',
        'https://*.googletagmanager.com',
    ];

    public static function build(string $nonce, bool $secure): string
    {
        $extra = self::tagOrigins();
        $nonceSource = "'nonce-{$nonce}'";

        $directives = [
            'default-src' => ["'self'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'self'"],
            'object-src' => ["'none'"],
            'script-src' => ["'self'", $nonceSource, ...self::SCRIPT, ...$extra],
            // Vue's server-rendered markup carries `style` attributes (aspect ratios, focal points); style
            // elements need the nonce.
            'style-src' => ["'self'", $nonceSource],
            'style-src-attr' => ["'unsafe-inline'"],
            'img-src' => ["'self'", 'data:', 'blob:', ...self::IMG, ...$extra],
            'font-src' => ["'self'", 'data:'],
            'media-src' => ["'self'", 'blob:'],
            'connect-src' => ["'self'", ...self::CONNECT, ...$extra],
            'frame-src' => self::FRAME,
            'manifest-src' => ["'self'"],
            'worker-src' => ["'self'", 'blob:'],
            'report-uri' => [self::REPORT_PATH],
        ];

        $parts = [];

        foreach ($directives as $name => $sources) {
            $parts[] = $name.' '.implode(' ', array_values(array_unique($sources)));
        }

        if ($secure) {
            $parts[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $parts);
    }

    /**
     * The https origins of the scripts and pixels saved under Settings → Scripts.
     *
     * @return list<string>
     */
    private static function tagOrigins(): array
    {
        try {
            $html = ScriptSnippet::render(Settings::get('scripts', 'head_html')).ScriptSnippet::render(Settings::get('scripts', 'body_end_html'));
        } catch (Throwable) {
            // A response must never fail because the settings could not be read (database down).
            return [];
        }

        if ($html === '' || preg_match_all('#\ssrc="(https://[^"/?\#]+)#i', $html, $matches) === 0) {
            return [];
        }

        return array_values(array_unique(array_map(strtolower(...), $matches[1])));
    }
}
