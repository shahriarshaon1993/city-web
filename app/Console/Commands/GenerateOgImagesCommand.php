<?php

namespace App\Console\Commands;

use App\Actions\Seo\GenerateOgImage;
use App\Models\Location;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('seo:og-images')]
#[Description('Generate the branded share image of published posts, projects and areas that have no cover (SEO-ONP-007)')]
class GenerateOgImagesCommand extends Command
{
    public function handle(GenerateOgImage $generate): int
    {
        $made = 0;

        foreach ([Post::class, Project::class, Location::class] as $model) {
            foreach ($model::query()->published()->get() as $entity) {
                if ($generate->handle($entity) !== null) {
                    $made++;
                }
            }
        }

        $this->info("{$made} share image(s) in use.");

        return self::SUCCESS;
    }
}
