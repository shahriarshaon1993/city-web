<?php

namespace App\Support\Seo\JsonLd;

use App\Models\Post;
use App\Support\News\NewsCopy;
use Spatie\SchemaOrg\BaseType;
use Spatie\SchemaOrg\Schema;

/**
 * SEO-SD-010: `BlogPosting`, or `NewsArticle` when the category is News or Press releases.
 */
final class ArticleNode
{
    /**
     * @param  array<string, mixed>  $article  `NewsArticle` prop
     */
    public static function make(Post $post, array $article, ?string $ogImageUrl): BaseType
    {
        $news = in_array($post->category?->slug, ['news', 'press-releases', 'press-release'], true);
        $url = (string) Nodes::absolute($article['url']);
        $author = $article['author']['name'] ?? NewsCopy::defaultAuthor();

        return ($news ? Schema::newsArticle() : Schema::blogPosting())
            ->headline((string) $article['title'])
            ->description($post->excerpt)
            ->image(array_values(array_filter([Nodes::absolute($ogImageUrl), Nodes::imageUrl($article['cover'])])) ?: null)
            ->datePublished(Nodes::moment($post->published_at))
            ->dateModified(Nodes::moment($post->updated_at ?? $post->published_at))
            ->setProperty('author', $author === NewsCopy::defaultAuthor() ? Nodes::organization() : Schema::person()->name((string) $author))
            ->setProperty('publisher', Nodes::organization())
            ->mainEntityOfPage($url);
    }
}
