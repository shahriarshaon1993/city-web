<?php

namespace App\Console\Commands;

use App\Actions\Seo\CheckSnapshotCoverage;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('snapshots:check {--notify : Tell the people who manage SEO when coverage is below the threshold}')]
#[Description('Measure how many published addresses have an up-to-date snapshot (SEO-REN-09)')]
class CheckSnapshotCoverageCommand extends Command
{
    public function handle(CheckSnapshotCoverage $check): int
    {
        $health = $check->handle((bool) $this->option('notify'));

        $this->line("Up to date: {$health['current']} of {$health['total']} ({$health['coverage']} %)");
        $this->line("Stale: {$health['stale']} · Missing: {$health['missing']} · Not answering 200: {$health['unavailable']}");

        foreach (array_slice($health['problems'], 0, 10) as $problem) {
            $this->line("  {$problem['state']}  {$problem['path']}");
        }

        return $health['coverage'] >= $health['threshold'] ? self::SUCCESS : self::FAILURE;
    }
}
