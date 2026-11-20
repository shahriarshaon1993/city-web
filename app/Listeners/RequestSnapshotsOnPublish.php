<?php

namespace App\Listeners;

use App\Actions\Seo\RequestSnapshotRender;
use App\Events\EntityPublished;
use App\Support\Seo\SnapshotUrls;

/**
 * CMS-PUB-006 step 3 / SEO-REN-04 (a): a publish (first time, or "Publish changes" to something already
 * live) asks the renderer for the entity's page and the pages that list it, debounced two minutes.
 */
final class RequestSnapshotsOnPublish
{
    public function __construct(private readonly RequestSnapshotRender $request) {}

    public function handle(EntityPublished $event): void
    {
        $this->request->handle(SnapshotUrls::affectedBy($event->entity));
    }
}
