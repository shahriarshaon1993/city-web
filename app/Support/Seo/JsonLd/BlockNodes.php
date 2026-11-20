<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\BaseType;
use Spatie\SchemaOrg\ItemList;
use Spatie\SchemaOrg\Schema;

/**
 * JSON-LD of what a builder page's blocks show: `faq` blocks (SEO-SD-012), a `team_grid` of the
 * leadership group (SEO-SD-013) and `video` blocks (SEO-SD-015). It reads the resolved block props,
 * so it only describes visible content.
 */
final class BlockNodes
{
    /**
     * @param  list<array<string, mixed>>  $blocks  resolved blocks (`type`, `data`)
     * @return list<BaseType>
     */
    public static function make(array $blocks, ?string $publishedAt): array
    {
        $faq = [];
        $nodes = [];

        foreach ($blocks as $block) {
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            switch ($block['type'] ?? null) {
                case 'faq':
                    array_push($faq, ...($data['items'] ?? []));

                    break;
                case 'team_grid':
                    if (($data['group'] ?? null) === 'leadership') {
                        $nodes[] = self::leaders($data['members'] ?? []);
                    }

                    break;
                case 'video':
                    $nodes[] = ProjectVideoNode::make($data['video'] ?? null, $publishedAt, $data['caption'] ?? null);

                    break;
            }
        }

        $nodes[] = FaqNode::make($faq);

        return array_values(array_filter($nodes));
    }

    /**
     * SEO-SD-013: a `Person` per leader inside an `ItemList`.
     *
     * @param  list<array<string, mixed>>  $members
     */
    private static function leaders(array $members): ?ItemList
    {
        $items = [];

        foreach ($members as $index => $member) {
            $items[] = Schema::listItem()->position($index + 1)->item(Schema::person()
                ->name((string) $member['name'])
                ->jobTitle($member['role'] ?? null)
                ->image(Nodes::imageUrl($member['photo'] ?? null))
                ->setProperty('worksFor', Nodes::organization())
                ->sameAs(isset($member['linkedin_url']) ? [$member['linkedin_url']] : null));
        }

        return $items === [] ? null : Schema::itemList()->itemListElement($items);
    }
}
