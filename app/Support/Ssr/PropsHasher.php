<?php

namespace App\Support\Ssr;

use Illuminate\Support\Arr;

/**
 * SEO-REN-03: `propsHash = sha256(json(page props without volatile keys) + asset version)`. A snapshot is
 * served only when the stored hash equals the hash of the page being asked for, so it can never show
 * content that changed after it was rendered.
 *
 * Both sides go through a JSON round trip and key sorting before hashing: the gateway has the PHP page
 * array, the upload endpoint has the JSON text the renderer fetched, and they must agree byte for byte.
 */
final class PropsHasher
{
    /**
     * Props that differ per visitor or per request and are never rendered into public markup: validation
     * errors, flash data, the visitor's cookie choice, the preview flag, and the honeypot name/time of the
     * forms (they change on every request and are read by the client from the live page object).
     */
    public const array VOLATILE = ['errors', 'flash', 'csrf', 'auth', 'preview', 'ui.consent', 'forms.spam'];

    /**
     * @param  array<string, mixed>  $page  an Inertia page object (`props`, `version`, …)
     */
    public static function hash(array $page): string
    {
        /** @var array<string, mixed> $props */
        $props = json_decode(json_encode($page['props'] ?? [], JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR) ?? [];

        Arr::forget($props, self::VOLATILE);

        $json = json_encode(self::sorted($props), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return hash('sha256', $json.'|'.(string) ($page['version'] ?? ''));
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function sorted(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = self::sorted($item);
            }
        }

        return $value;
    }
}
