<?php

namespace App\Console\Commands;

use App\Actions\Seo\TriggerSnapshotRender;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('snapshots:render {path?* : Paths to render, such as /projects/lakeview; none renders every address of the sitemaps}')]
#[Description('Ask the GitHub renderer to pre-render pages (SEO-REN-04); the deploy workflow uses it with no path')]
class RenderSnapshotsCommand extends Command
{
    public function handle(TriggerSnapshotRender $trigger): int
    {
        /** @var list<string> $paths */
        $paths = array_values((array) $this->argument('path'));

        $result = $trigger->handle($paths === [] ? null : $paths);

        $this->{$result['ok'] ? 'info' : 'error'}($result['message']);

        return $result['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
