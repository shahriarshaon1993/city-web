<?php

namespace App\Support\Seo\JsonLd;

use App\Support\Seo\SeoData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use Spatie\SchemaOrg\GeoCoordinates;
use Spatie\SchemaOrg\ImageObject;
use Spatie\SchemaOrg\PostalAddress;
use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\Type;

/**
 * Small helpers the JSON-LD builders share (SEO-SD-*): absolute URLs, `@id`s, images, dates and the
 * plain-array form a `@graph` holds. Everything here reads props that are already visible on the page.
 */
final class Nodes
{
    /**
     * A node as a plain array without its own `@context` (the graph carries it).
     *
     * @param  Type|array<string, mixed>  $node
     * @return array<string, mixed>
     */
    public static function plain(Type|array $node): array
    {
        if (is_array($node)) {
            return $node;
        }

        $array = $node->toArray();
        unset($array['@context']);

        return $array;
    }

    /** `{site}/path` for a root-relative URL; an absolute URL stays as it is. */
    public static function absolute(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : SeoData::absoluteUrl($url);
    }

    public static function organizationId(): string
    {
        return SeoData::absoluteUrl('/').'#organization';
    }

    /**
     * A reference to the Organization node.
     *
     * @return array{'@id': string}
     */
    public static function organization(): array
    {
        return ['@id' => self::organizationId()];
    }

    /**
     * The JPEG URL of a `MediaImage` prop, absolute.
     *
     * @param  array<string, mixed>|null  $image
     */
    public static function imageUrl(?array $image): ?string
    {
        $url = $image['fallback'] ?? null;

        return is_string($url) ? self::absolute($url) : null;
    }

    /**
     * @param  array<string, mixed>|null  $image
     */
    public static function imageObject(?array $image): ?ImageObject
    {
        $url = self::imageUrl($image);

        if ($url === null) {
            return null;
        }

        // No width/height: a `MediaImage` reports the original's size, not that of the JPEG at this URL.
        return Schema::imageObject()->url($url);
    }

    /**
     * Distinct absolute JPEG URLs of the `MediaImage` props among the values (others are skipped).
     *
     * @param  array<mixed>  $images
     * @return list<string>
     */
    public static function imageUrls(array $images, int $limit = 6): array
    {
        $urls = [];

        foreach ($images as $image) {
            $url = is_array($image) ? self::imageUrl($image) : null;

            if ($url !== null && ! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return array_slice($urls, 0, $limit);
    }

    public static function address(?string $street, ?string $locality, ?string $postalCode = null): PostalAddress
    {
        return Schema::postalAddress()
            ->streetAddress($street)
            ->addressLocality($locality)
            ->postalCode($postalCode)
            ->addressCountry('BD');
    }

    public static function geo(int|float|null $latitude, int|float|null $longitude): ?GeoCoordinates
    {
        return $latitude === null || $longitude === null
            ? null
            : Schema::geoCoordinates()->latitude((float) $latitude)->longitude((float) $longitude);
    }

    /** Plain text from stored HTML, collapsed to one line and cut at a word. */
    public static function text(?string $html, int $limit = 300): ?string
    {
        if ($html === null) {
            return null;
        }

        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('</p>', ' </p>', $html)), ENT_QUOTES | ENT_HTML5)));

        return $text === '' ? null : Str::limit($text, $limit, '…', preserveWords: true);
    }

    /** A moment in Asia/Dhaka, written as `2026-11-10T10:00:00+06:00`. */
    public static function moment(CarbonInterface|string|null $date): ?CarbonImmutable
    {
        return $date === null ? null : CarbonImmutable::parse($date)->setTimezone('Asia/Dhaka');
    }

    /** `PT2M14S` for 134 seconds. */
    public static function duration(?int $seconds): ?string
    {
        if ($seconds === null || $seconds <= 0) {
            return null;
        }

        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $rest = $seconds % 60;

        return 'PT'.($hours > 0 ? $hours.'H' : '').($minutes > 0 ? $minutes.'M' : '').($rest > 0 || ($hours === 0 && $minutes === 0) ? $rest.'S' : '');
    }
}
