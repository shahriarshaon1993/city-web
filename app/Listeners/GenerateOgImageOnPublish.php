<?php

namespace App\Listeners;

use App\Actions\Seo\GenerateOgImage;
use App\Events\EntityPublished;
use App\Models\Location;
use App\Models\Post;
use App\Models\Project;

/**
 * SEO-ONP-007: a published post, project or area without a cover gets a generated share image. Raised
 * after the commit; a failure is reported and never stops the publish (as DEC-88 for notifications).
 */
final class GenerateOgImageOnPublish
{
    public function __construct(private readonly GenerateOgImage $generate) {}

    public function handle(EntityPublished $event): void
    {
        $entity = $event->entity;

        if (! $entity instanceof Post && ! $entity instanceof Project && ! $entity instanceof Location) {
            return;
        }

        try {
            $this->generate->handle($entity);
        } catch (\Throwable $exception) {
            report($exception);
        }
    }
}
