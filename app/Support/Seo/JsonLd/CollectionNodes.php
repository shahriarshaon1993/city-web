<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\CollectionPage;
use Spatie\SchemaOrg\ItemList;
use Spatie\SchemaOrg\Schema;

/**
 * SEO-SD-008 and SEO-SD-009: a `CollectionPage` whose `mainEntity` is an `ItemList` of the projects on
 * the current page (listing and facet pages, area pages).
 */
final class CollectionNodes
{
    /**
     * SEO-SD-009: project listing and facet pages.
     *
     * @param  list<array<string, mixed>>  $projects  ProjectCard props of this page
     * @param  array<string, mixed>  $paging  `page` and `per_page` of the results meta
     */
    public static function listing(string $url, string $name, ?string $description, array $projects, array $paging): CollectionPage
    {
        return Schema::collectionPage()
            ->url($url)
            ->name($name)
            ->description($description)
            ->mainEntity(self::items($projects, self::offset($paging)));
    }

    /**
     * SEO-SD-008: an area page; `about` is the place itself.
     *
     * @param  array<string, mixed>  $area  name, city
     * @param  array{lat: float, lng: float}|null  $centre
     * @param  list<array<string, mixed>>  $projects
     * @param  array<string, mixed>  $paging
     */
    public static function area(string $url, string $name, ?string $description, array $area, ?array $centre, array $projects, array $paging): CollectionPage
    {
        return Schema::collectionPage()
            ->url($url)
            ->name($name)
            ->description($description)
            ->about(Schema::place()
                ->name((string) $area['name'])
                ->geo(Nodes::geo($centre['lat'] ?? null, $centre['lng'] ?? null))
                ->containedInPlace(Schema::city()->name((string) $area['city'])))
            ->mainEntity(self::items($projects, self::offset($paging)));
    }

    /**
     * Items before this page, so positions keep counting across pages.
     *
     * @param  array<string, mixed>  $paging
     */
    private static function offset(array $paging): int
    {
        return (max(1, (int) ($paging['page'] ?? 1)) - 1) * (int) ($paging['per_page'] ?? 0);
    }

    /**
     * @param  list<array<string, mixed>>  $projects
     */
    private static function items(array $projects, int $offset): ItemList
    {
        $items = [];

        foreach ($projects as $index => $project) {
            $items[] = Schema::listItem()
                ->position($offset + $index + 1)
                ->url(Nodes::absolute($project['url']))
                ->name((string) $project['name']);
        }

        return Schema::itemList()->numberOfItems(count($items))->itemListElement($items ?: null);
    }
}
