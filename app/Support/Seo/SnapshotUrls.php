<?php

namespace App\Support\Seo;

use App\Enums\SitemapSection;
use App\Models\JobPost;
use App\Models\Location;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Queries\Site\SitemapEntries;
use App\Support\Search\ProjectFilters;
use Illuminate\Database\Eloquent\Model;

/**
 * SEO-REN-04 (a): which public addresses a change touches, so the renderer redoes exactly those: the
 * entity's own page, its listing and landing pages, the home page (featured blocks, news block, search
 * options) and the location pages of its area. The props hash decides what is actually served, so asking
 * for one URL too many only costs render time; one too few leaves that page on the client-rendered shell
 * until the nightly run.
 */
final class SnapshotUrls
{
    /**
     * @return list<string>
     */
    public static function affectedBy(Model $entity): array
    {
        $paths = match (true) {
            $entity instanceof Project => self::project($entity),
            $entity instanceof Post => self::post($entity),
            $entity instanceof Location => ['/locations', '/projects', '/', '/locations/'.$entity->slug],
            $entity instanceof Page => [$entity->path()],
            $entity instanceof JobPost => [$entity->path(), '/careers'],
            default => [],
        };

        return array_values(array_unique($paths));
    }

    /**
     * Every address the sitemaps list: what must have a current snapshot (SEO-REN-09).
     *
     * @return list<string>
     */
    public static function published(): array
    {
        $paths = [];

        foreach (SitemapSection::cases() as $section) {
            foreach (SitemapEntries::for($section) as $entry) {
                $paths[$entry['path']] = true;
            }
        }

        return array_keys($paths);
    }

    /**
     * @return list<string>
     */
    private static function project(Project $project): array
    {
        $segment = $project->segment->value;
        $status = $project->lifecycle->value;
        $paths = [
            '/projects/'.$project->slug,
            '/projects',
            '/projects/type/'.ProjectFilters::urlSlug($segment),
            '/projects/status/'.ProjectFilters::urlSlug($status),
            '/locations',
            '/',
        ];

        $area = $project->location;

        if ($area !== null) {
            $paths[] = '/locations/'.$area->slug;
            $paths[] = '/locations/'.$area->slug.'/'.ProjectFilters::urlSlug($segment);
        }

        return $paths;
    }

    /**
     * @return list<string>
     */
    private static function post(Post $post): array
    {
        $paths = [$post->path(), '/news', '/'];

        if ($post->category !== null) {
            $paths[] = $post->category->path();
        }

        return $paths;
    }
}
