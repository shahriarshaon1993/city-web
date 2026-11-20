<?php

namespace App\Support\News;

use App\Support\Seo\SeoData;
use App\Support\Settings\PageCopy;

/**
 * Labels and headings of PG-12…14 (CMS-000a: copy comes from props, not from Vue) and the share links of
 * CMP-SHARE-01. The prose is read from Settings → Page copy (CMS-000); headings and button labels are fixed (CMS-000a).
 */
final class NewsCopy
{
    /** The byline of a post with no author chosen (Settings → Page copy). */
    public static function defaultAuthor(): string
    {
        return PageCopy::get('news_default_author');
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            'index_title' => PageCopy::get('news_title'),
            'index_intro' => PageCopy::get('news_intro'),
            'index_description' => PageCopy::get('news_description'),
            'all_label' => 'All',
            'categories_label' => 'Categories',
            'tag_title' => 'Tagged “{tag}”',
            'tag_intro' => PageCopy::get('news_tag_intro'),
            'tag_description' => PageCopy::get('news_tag_description'),
            'empty_title' => 'No articles here yet',
            'empty_body' => PageCopy::get('news_empty_body'),
            'empty_action' => 'All news',
            'by_label' => 'By',
            'projects_heading' => 'Projects in this article',
            'tags_label' => 'Tagged',
            'related_heading' => 'Keep reading',
            'related_view_all' => 'All news',
            'newsletter_heading' => PageCopy::get('news_newsletter_heading'),
            'newsletter_text' => PageCopy::get('news_newsletter_text'),
            'share_heading' => 'Share this article',
            'share_copy_label' => 'Copy link',
            'share_copied' => 'Link copied',
            'share_failed' => 'Could not copy the link. Copy it from the address bar instead.',
            'watch_video' => 'Watch the video on YouTube',
            'rss_title' => PageCopy::get('news_rss_title'),
        ];
    }

    /**
     * CMP-SHARE-01: share-intent URLs on the three networks (no SDKs).
     *
     * @return array<string, mixed>
     */
    public static function share(string $slug, string $title): array
    {
        $copy = self::labels();
        $url = SeoData::absoluteUrl('/news/'.$slug);
        $encodedUrl = rawurlencode($url);

        return [
            'url' => $url,
            'title' => $title,
            'heading' => $copy['share_heading'],
            'copy_label' => $copy['share_copy_label'],
            'copied_message' => $copy['share_copied'],
            'failed_message' => $copy['share_failed'],
            'links' => [
                ['network' => 'facebook', 'label' => 'Facebook', 'href' => 'https://www.facebook.com/sharer/sharer.php?u='.$encodedUrl],
                ['network' => 'linkedin', 'label' => 'LinkedIn', 'href' => 'https://www.linkedin.com/sharing/share-offsite/?url='.$encodedUrl],
                ['network' => 'whatsapp', 'label' => 'WhatsApp', 'href' => 'https://wa.me/?text='.rawurlencode($title.' '.$url)],
            ],
        ];
    }
}
