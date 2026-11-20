<?php

namespace App\Queries\Site;

use App\Enums\Lifecycle;
use App\Enums\Segment;
use App\Enums\SitemapSection;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\SeoMeta;
use App\Models\Tag;
use App\Support\Media\AssetMap;
use App\Support\Media\MediaKind;
use App\Support\Search\ProjectFilters;
use App\Support\Seo\LocationMeta;
use App\Support\Seo\SeoData;
use App\Support\Settings\Settings;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * SEO-TEC-011 / SEO-TEC-012: what each sitemap lists. Only published, indexable, canonical addresses:
 * a draft, archived or deleted item never appears, and neither does one whose SEO panel says noindex or
 * points its canonical somewhere else. Areas follow FR-LOC-003/004, so a thin area stays out. Nothing
 * here is cached: the files are built rarely and read straight from the tables.
 *
 * @phpstan-type Entry array{path: string, lastmod: CarbonInterface|null, images: list<string>}
 */
final class SitemapEntries
{
    /** SEO-TEC-011: a project or post lists its cover and up to this many gallery photos. */
    public const int GALLERY_IMAGES = 10;

    /**
     * @return list<Entry>
     */
    public static function for(SitemapSection $section): array
    {
        if ((bool) Settings::group('seo')['noindex']) {
            return [];
        }

        return match ($section) {
            SitemapSection::Pages => self::pages(),
            SitemapSection::Projects => self::projects(),
            SitemapSection::Locations => self::locations(),
            SitemapSection::Facets => self::facets(),
            SitemapSection::News => self::news(),
            SitemapSection::Careers => self::careers(),
        };
    }

    /**
     * @return list<Entry>
     */
    private static function pages(): array
    {
        $entries = [];

        foreach (Page::query()->published()->with('seoMeta')->orderBy('id')->get() as $page) {
            if (self::listed($page->seoMeta, $page->path())) {
                $entries[] = self::entry($page->path(), $page->updated_at);
            }
        }

        // PG-17 / PG-18: fixed pages whose copy lives in code.
        return [...$entries, self::entry('/faq'), self::entry('/contact')];
    }

    /**
     * @return list<Entry>
     */
    private static function projects(): array
    {
        $projects = Project::query()->published()->with('seoMeta')->orderBy('id')->get();
        $assets = AssetMap::load($projects->flatMap(fn (Project $project): array => [
            $project->cover_asset_id,
            ...array_slice(array_column($project->gallery ?? [], 'asset_id'), 0, self::GALLERY_IMAGES),
        ]));

        $entries = [self::entry('/projects', $projects->max('updated_at'))];

        foreach ($projects as $project) {
            $path = '/projects/'.$project->slug;

            if (self::listed($project->seoMeta, $path)) {
                $entries[] = self::entry($path, $project->updated_at, self::images($assets, $project->cover_asset_id, $project->gallery ?? []));
            }
        }

        return $entries;
    }

    /**
     * FR-LOC-003: an area needs a published project and a 150-word intro; FR-LOC-004: an area × type
     * page needs two projects of that type and its own intro.
     *
     * @return list<Entry>
     */
    private static function locations(): array
    {
        $counts = [];

        Project::query()->published()->toBase()
            ->selectRaw('location_id, segment, count(*) as total')->groupBy('location_id', 'segment')->get()
            ->each(function (object $row) use (&$counts): void {
                $counts[(int) $row->location_id][(string) $row->segment] = (int) $row->total;
            });

        $entries = [self::entry('/locations')];

        foreach (Location::query()->areas()->published()->with('seoMeta')->orderBy('id')->get() as $area) {
            $perSegment = $counts[$area->id] ?? [];
            $path = '/locations/'.$area->slug;

            if (LocationMeta::areaIndexable(array_sum($perSegment), (string) $area->intro) && self::listed($area->seoMeta, $path)) {
                $entries[] = self::entry($path, $area->updated_at);
            }

            foreach (ProjectFilters::SEGMENTS as $segment) {
                $own = trim(strip_tags((string) ($area->segment_intros[$segment] ?? '')));

                if (($perSegment[$segment] ?? 0) >= 2 && $own !== '') {
                    $entries[] = self::entry("{$path}/".ProjectFilters::urlSlug($segment), $area->updated_at);
                }
            }
        }

        return $entries;
    }

    /**
     * SEO-TEC-020: the type and status landing pages, once they have a project to show.
     *
     * @return list<Entry>
     */
    private static function facets(): array
    {
        $entries = [];

        foreach ([['segment', 'type', array_column(Segment::cases(), 'value')], ['lifecycle', 'status', array_column(Lifecycle::cases(), 'value')]] as [$column, $prefix, $values]) {
            $rows = Project::query()->published()->toBase()
                ->selectRaw("{$column} as facet, max(updated_at) as modified")->groupBy($column)->get()->keyBy('facet');

            foreach ($values as $value) {
                if ($rows->has($value)) {
                    $entries[] = self::entry("/projects/{$prefix}/".ProjectFilters::urlSlug($value), Carbon::parse($rows[$value]->modified));
                }
            }
        }

        return $entries;
    }

    /**
     * @return list<Entry>
     */
    private static function news(): array
    {
        $posts = Post::query()->published()->with(['seoMeta', 'cover.media'])->orderByDesc('published_at')->orderByDesc('id')->get();
        $entries = [self::entry('/news', $posts->max('updated_at'))];

        foreach (NewsQuery::categories() as $category) {
            if ($category->getAttribute('posts_count') > 0) {
                $entries[] = self::entry($category->path());
            }
        }

        foreach (Tag::query()->withCount(['posts' => fn ($posts) => $posts->published()])->orderBy('id')->get() as $tag) {
            if ($tag->getAttribute('posts_count') >= NewsQuery::TAG_INDEX_MIN) {
                $entries[] = self::entry($tag->path());
            }
        }

        foreach ($posts as $post) {
            if (self::listed($post->seoMeta, $post->path())) {
                $entries[] = self::entry($post->path(), $post->updated_at, self::images(null, null, [], $post->cover));
            }
        }

        return $entries;
    }

    /**
     * SEO-TEC-012: a closed job, or one past its deadline, is not listed.
     *
     * @return list<Entry>
     */
    private static function careers(): array
    {
        $jobs = JobPost::query()->acceptingApplications()->with('seoMeta')->orderBy('id')->get();
        $entries = [self::entry('/careers', $jobs->max('updated_at'))];

        foreach ($jobs as $job) {
            if (self::listed($job->seoMeta, $job->path())) {
                $entries[] = self::entry($job->path(), $job->updated_at);
            }
        }

        return $entries;
    }

    /**
     * Indexable and canonical to itself: the editor's SEO panel did not say noindex or name another address.
     */
    private static function listed(?SeoMeta $meta, string $path): bool
    {
        if ($meta === null) {
            return true;
        }

        if (filled($meta->robots) && $meta->robots !== SeoData::ROBOTS_INDEX) {
            return false;
        }

        return blank($meta->canonical_url) || rtrim((string) $meta->canonical_url, '/') === rtrim(SeoData::absoluteUrl($path), '/');
    }

    /**
     * @param  list<string>  $images
     * @return Entry
     */
    private static function entry(string $path, ?CarbonInterface $lastmod = null, array $images = []): array
    {
        return ['path' => $path, 'lastmod' => $lastmod, 'images' => $images];
    }

    /**
     * The cover first, then the first gallery photos; videos and files without a stored original are skipped.
     *
     * @param  list<array{asset_id: int}>  $gallery
     * @return list<string>
     */
    private static function images(?AssetMap $assets, ?int $coverId, array $gallery, ?MediaAsset $cover = null): array
    {
        $found = [$cover ?? $assets?->asset($coverId)];

        foreach (array_slice($gallery, 0, self::GALLERY_IMAGES) as $item) {
            $found[] = $assets?->asset($item['asset_id']);
        }

        $urls = [];

        foreach ($found as $asset) {
            $url = $asset?->kind === MediaKind::Image ? $asset->url() : null;

            if ($url !== null) {
                $urls[] = str_starts_with($url, 'http') ? $url : SeoData::absoluteUrl($url);
            }
        }

        return array_values(array_unique($urls));
    }
}
