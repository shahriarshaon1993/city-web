<?php

namespace App\Console\Commands;

use App\Queries\Admin\LaunchReadiness;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('launch:check')]
#[Description('Show which DEP-LAUNCH-01 items the application can verify itself; exits with an error while any item fails')]
class LaunchCheckCommand extends Command
{
    public function handle(LaunchReadiness $readiness): int
    {
        $rows = $readiness->handle();
        $group = null;

        foreach ($rows as $row) {
            if ($row['group'] !== $group) {
                $group = $row['group'];
                $this->newLine();
                $this->line("<fg=white;options=bold>{$group}</>");
            }

            $mark = match ($row['status']) {
                LaunchReadiness::OK => '<fg=green>ok  </>',
                LaunchReadiness::WARN => '<fg=yellow>warn</>',
                default => '<fg=red>FAIL</>',
            };

            $this->line("  {$mark} {$row['label']}".($row['detail'] === '' ? '' : " <fg=gray>— {$row['detail']}</>"));
        }

        $counts = array_count_values(array_column($rows, 'status'));

        $this->newLine();
        $this->line(sprintf('%d ok, %d to decide, %d failing.', $counts[LaunchReadiness::OK] ?? 0, $counts[LaunchReadiness::WARN] ?? 0, $counts[LaunchReadiness::FAIL] ?? 0));
        $this->line('Not checked here (DNS, mail records, Search Console submission, uptime monitor, Lighthouse): see docs/launch/launch-checklist.md.');

        return ($counts[LaunchReadiness::FAIL] ?? 0) > 0 ? self::FAILURE : self::SUCCESS;
    }
}
