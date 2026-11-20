<?php

namespace App\Support\Shortlist;

use App\Support\Catalog\CatalogCopy;
use App\Support\Settings\PageCopy;

/**
 * Shortlist and compare (PG-20 / PG-21, FR-SHORT-002/003) template copy and the `?ids=` parsing; the
 * projects themselves come from App\Queries\Site\ShortlistProjects.
 */
final class ShortlistCopy
{
    /** FR-SHORT-001, same as SHORTLIST_MAX in useShortlist.ts. */
    public const int SHORTLIST_MAX = 20;

    /** FR-SHORT-003, same as COMPARE_MAX in useCompare.ts. */
    public const int COMPARE_MAX = 3;

    /**
     * PG-20 / PG-21 copy: the prose is read from Settings → Page copy, the rest are fixed labels (CMS-000a).
     *
     * @return array<string, string>
     */
    public static function copy(): array
    {
        return [
            'shortlist_title' => PageCopy::get('shortlist_title'),
            'shortlist_description' => PageCopy::get('shortlist_description'),
            'shortlist_note' => PageCopy::get('shortlist_note'),
            'shortlist_empty_title' => PageCopy::get('shortlist_empty_title'),
            'shortlist_empty_body' => PageCopy::get('shortlist_empty_body'),
            'shortlist_unavailable_body' => PageCopy::get('shortlist_unavailable_body'),
            'shortlist_enquire_overline' => 'Your shortlist',
            'shortlist_enquire_title' => PageCopy::get('shortlist_enquire_title'),
            'shortlist_enquire_text' => PageCopy::get('shortlist_enquire_text'),
            'shortlist_compare_hint' => PageCopy::get('shortlist_compare_hint'),
            'compare_title' => PageCopy::get('compare_title'),
            'compare_description' => PageCopy::get('compare_description'),
            'compare_intro' => PageCopy::get('compare_intro'),
            'compare_empty_title' => PageCopy::get('compare_empty_title'),
            'compare_empty_body' => PageCopy::get('compare_empty_body'),
            'compare_legend' => 'Tinted rows: the values differ',
            'compare_add' => 'Add a project',
            'compare_amenities' => 'Amenities',
            'price_on_request' => CatalogCopy::priceOnRequest(),
        ];
    }

    /**
     * `?ids=3,1,7` → distinct positive IDs in the given order, at most `$max`.
     *
     * @return list<int>
     */
    public static function ids(mixed $raw, int $max): array
    {
        if (! is_string($raw)) {
            return [];
        }

        $ids = [];

        foreach (explode(',', $raw) as $part) {
            $part = trim($part);

            if (preg_match('/^[1-9]\d{0,8}$/', $part) === 1 && ! in_array((int) $part, $ids, true)) {
                $ids[] = (int) $part;
            }
        }

        return array_slice($ids, 0, $max);
    }
}
