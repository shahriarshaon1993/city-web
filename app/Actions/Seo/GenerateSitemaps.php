<?php

namespace App\Actions\Seo;

use App\Actions\Activity\LogActivity;
use App\Enums\SitemapSection;
use App\Models\User;
use App\Queries\Site\SitemapEntries;
use App\Support\Seo\SeoData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Sitemap as SitemapTag;
use Spatie\Sitemap\Tags\Url;

/**
 * SEO-TEC-011: writes the sitemap files as static files: `public/sitemap.xml` (the index) and
 * `public/sitemaps/{pages,projects,locations,facets,news,careers}.xml`. Each file is written to a
 * temporary name and renamed, so a crawler never reads half a file. Passing sections rebuilds only those
 * (the index is always refreshed). Two runs never overlap. `$actor` is set when a person asked for it
 * (the SEO screen, the Maintenance screen), which writes one audit entry.
 */
final class GenerateSitemaps
{
    public const string DIRECTORY = 'sitemaps';

    public const string INDEX = 'sitemap.xml';

    public function __construct(private readonly LogActivity $logActivity) {}

    /**
     * @param  list<SitemapSection>|null  $only
     * @return array<string, int> URL count of every file written, by section value
     */
    public function handle(?array $only = null, ?User $actor = null): array
    {
        $counts = Cache::lock('sitemaps:generate', 120)->block(60, function () use ($only): array {
            $counts = [];

            File::ensureDirectoryExists(public_path(self::DIRECTORY));

            foreach ($only ?? SitemapSection::cases() as $section) {
                $counts[$section->value] = $this->writeSection($section);
            }

            $this->writeIndex();

            return $counts;
        });

        if ($actor !== null) {
            $this->logActivity->handle('seo', 'updated', 'Sitemaps regenerated', $actor, null, ['urls' => array_sum($counts)]);
        }

        return $counts;
    }

    public static function path(SitemapSection $section): string
    {
        return public_path(self::DIRECTORY.'/'.$section->file());
    }

    public static function indexPath(): string
    {
        return public_path(self::INDEX);
    }

    private function writeSection(SitemapSection $section): int
    {
        $sitemap = Sitemap::create();
        $entries = SitemapEntries::for($section);

        foreach ($entries as $entry) {
            $url = Url::create(SeoData::absoluteUrl($entry['path']));

            if ($entry['lastmod'] !== null) {
                $url->setLastModificationDate($entry['lastmod']);
            }

            foreach ($entry['images'] as $image) {
                $url->addImage($image);
            }

            $sitemap->add($url);
        }

        $this->put(self::path($section), $sitemap->render());

        return count($entries);
    }

    private function writeIndex(): void
    {
        $index = SitemapIndex::create();

        foreach (SitemapSection::cases() as $section) {
            $tag = SitemapTag::create(SeoData::absoluteUrl(self::DIRECTORY.'/'.$section->file()));

            if (is_file(self::path($section))) {
                $tag->setLastModificationDate(now()->setTimestamp((int) filemtime(self::path($section))));
            }

            $index->add($tag);
        }

        $this->put(self::indexPath(), $index->render());
    }

    private function put(string $path, string $xml): void
    {
        $temporary = $path.'.tmp';

        File::put($temporary, $xml);
        rename($temporary, $path);
    }
}
