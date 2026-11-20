<?php

namespace App\Queries\Admin;

use App\Actions\Seo\GenerateSitemaps;
use App\Enums\SitemapSection;
use App\Support\Seo\SeoData;
use Illuminate\Support\Carbon;

/**
 * ADM-SCR-14 Sitemaps tab: what the written files say right now (last written, URL count per file).
 * Read from the files themselves, so the numbers cannot drift from what crawlers get and a cache clear
 * loses nothing.
 */
final class SitemapStatus
{
    /**
     * @return array{
     *     generated_at: string|null,
     *     index_url: string,
     *     sections: list<array{value: string, label: string, description: string, url: string, urls: int|null, generated_at: string|null}>
     * }
     */
    public function handle(): array
    {
        $index = GenerateSitemaps::indexPath();

        return [
            'generated_at' => is_file($index) ? Carbon::createFromTimestamp((int) filemtime($index))->toIso8601String() : null,
            'index_url' => SeoData::absoluteUrl(GenerateSitemaps::INDEX),
            'sections' => array_map(function (SitemapSection $section): array {
                $path = GenerateSitemaps::path($section);
                $exists = is_file($path);

                return [
                    'value' => $section->value,
                    'label' => $section->label(),
                    'description' => $section->description(),
                    'url' => SeoData::absoluteUrl(GenerateSitemaps::DIRECTORY.'/'.$section->file()),
                    'urls' => $exists ? substr_count((string) file_get_contents($path), '<url>') : null,
                    'generated_at' => $exists ? Carbon::createFromTimestamp((int) filemtime($path))->toIso8601String() : null,
                ];
            }, SitemapSection::cases()),
        ];
    }
}
