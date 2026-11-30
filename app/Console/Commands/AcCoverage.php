<?php

namespace App\Console\Commands;

use App\Services\Support\AcCoverage as AcCoverageService;
use Illuminate\Console\Command;

class AcCoverage extends Command
{
    protected $signature = 'app:ac-coverage
        {--current= : Override the current milestone (defaults to config/ac-milestones.php)}';

    protected $description = 'Fail when an AC of the current or a past milestone has no test (KT-22)';

    public function handle(): int
    {
        $milestones = config('ac-milestones.milestones', []);
        $current = $this->option('current') !== null
            ? (int) $this->option('current')
            : (int) config('ac-milestones.current');
        $expectedTotal = (int) config('ac-milestones.total');

        $report = (new AcCoverageService(
            base_path('docs/PRD.md'),
            base_path('docs/TRD.md'),
            base_path('tests'),
        ))->report($milestones, $current);

        $failed = false;

        if ($report['total'] !== $expectedTotal) {
            $this->error("AC catalogue changed: found {$report['total']} definitions, expected {$expectedTotal}.");
            $failed = true;
        }

        if ($report['unmapped'] !== []) {
            $this->error('AC without a milestone owner: '.implode(', ', $report['unmapped']));
            $failed = true;
        }

        if ($report['unknown'] !== []) {
            $this->error('AC in config/ac-milestones.php but not in the docs: '.implode(', ', $report['unknown']));
            $failed = true;
        }

        if ($report['missing'] !== []) {
            $this->error("Milestone <= {$current} without a test: ".implode(', ', $report['missing']));
            $failed = true;
        }

        if ($failed) {
            return self::FAILURE;
        }

        $this->info(sprintf(
            'AC coverage OK: %d/%d required for milestone <= %d (catalogue %d).',
            count($report['required']),
            $report['total'],
            $current,
            $expectedTotal,
        ));

        return self::SUCCESS;
    }
}
