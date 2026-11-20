<?php

namespace App\Console\Commands;

use App\Actions\Seo\GenerateSitemaps;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('sitemaps:generate')]
#[Description('Rebuild /sitemap.xml and the six files under public/sitemaps (SEO-TEC-011)')]
class GenerateSitemapsCommand extends Command
{
    public function handle(GenerateSitemaps $generate): int
    {
        $counts = $generate->handle();

        foreach ($counts as $section => $urls) {
            $this->line(str_pad($section.'.xml', 16)."{$urls} URL(s)");
        }

        $this->info('Sitemaps written to public/.');

        return self::SUCCESS;
    }
}
