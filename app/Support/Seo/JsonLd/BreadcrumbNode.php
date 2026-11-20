<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\BreadcrumbList;
use Spatie\SchemaOrg\Schema;

/**
 * SEO-SD-004: the `BreadcrumbList` matching CMP-BREAD-01. The current page is the last item
 * without a URL.
 *
 * @phpstan-import-type Crumb from \App\Support\Seo\SeoData
 */
final class BreadcrumbNode
{
    /**
     * @param  list<Crumb>  $crumbs
     */
    public static function make(array $crumbs, string $id): BreadcrumbList
    {
        $items = [];

        foreach ($crumbs as $index => $crumb) {
            $items[] = Schema::listItem()
                ->position($index + 1)
                ->name($crumb['label'])
                ->setProperty('item', Nodes::absolute($crumb['url']));
        }

        return Schema::breadcrumbList()->identifier($id)->itemListElement($items);
    }
}
