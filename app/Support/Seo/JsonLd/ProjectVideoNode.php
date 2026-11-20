<?php

namespace App\Support\Seo\JsonLd;

use Spatie\SchemaOrg\Schema;
use Spatie\SchemaOrg\VideoObject;

/**
 * SEO-SD-015: the `VideoObject` of a project video or a video block. Google needs a thumbnail, a name
 * and an upload date, so a video without a poster gets no node.
 */
final class ProjectVideoNode
{
    /**
     * @param  array<string, mixed>|null  $video  `ProjectVideo` prop
     */
    public static function make(?array $video, ?string $uploadDate, ?string $description = null): ?VideoObject
    {
        $thumbnail = Nodes::imageUrl($video['poster'] ?? null);
        $uploaded = Nodes::moment($uploadDate);

        if ($video === null || $thumbnail === null || $uploaded === null) {
            return null;
        }

        $node = Schema::videoObject()
            ->name((string) $video['title'])
            ->description($description ?? (string) $video['title'])
            ->thumbnailUrl($thumbnail)
            ->uploadDate($uploaded)
            ->setProperty('duration', Nodes::duration($video['duration_seconds'] ?? null));

        return $video['type'] === 'youtube'
            ? $node->setProperty('embedUrl', 'https://www.youtube-nocookie.com/embed/'.$video['youtube_id'])
            : $node->setProperty('contentUrl', Nodes::absolute($video['mp4']));
    }
}
