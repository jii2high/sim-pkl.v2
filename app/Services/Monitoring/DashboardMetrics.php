<?php

namespace App\Services\Monitoring;

use App\Enums\ApplicationStatus;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\Report;
use App\Services\Scope\VisibleTo;
use App\Services\Support\StuckDetector;
use Illuminate\Database\Eloquent\Builder;

/**
 * TRD §14.3 (M8.3-1): M6 is a `COUNT ... GROUP BY` per status and M3 is the
 * number of stuck applications plus stuck reports inside the role's scope. No
 * aggregate tables and no raw SQL, so the numbers always equal the database.
 */
final class DashboardMetrics
{
    public function __construct(private readonly StuckDetector $detector) {}

    /**
     * @return array{applications: array<string, int>, reports: array<string, int>, stuck: int}
     */
    public function for(VisibleTo $scope): array
    {
        return [
            'applications' => $this->applicationCounts($scope->applications()),
            'reports' => $this->reportCounts($scope->reports()),
            'stuck' => $this->stuckCount($scope),
        ];
    }

    /**
     * @param  Builder<Application>  $applications
     * @return array<string, int>
     */
    public function applicationCounts(Builder $applications): array
    {
        $counts = [];

        foreach (ApplicationStatus::cases() as $status) {
            $counts[$status->value] = (clone $applications)->where('status', $status->value)->count();
        }

        return $counts;
    }

    /**
     * @param  Builder<Report>  $reports
     * @return array<string, int>
     */
    public function reportCounts(Builder $reports): array
    {
        $counts = [];

        foreach (ReportStatus::cases() as $status) {
            $counts[$status->value] = (clone $reports)->where('status', $status->value)->count();
        }

        return $counts;
    }

    public function stuckCount(VisibleTo $scope): int
    {
        $applicationIds = $this->detector->stuckApplications()
            ->map(fn (array $row): int => $row['application']->id)
            ->all();
        $reportIds = $this->detector->stuckReports()
            ->map(fn (array $row): int => $row['report']->id)
            ->all();

        $applications = $applicationIds === []
            ? 0
            : $scope->applications()->whereIn('id', $applicationIds)->count();

        $reports = $reportIds === []
            ? 0
            : $scope->reports()->whereIn('id', $reportIds)->count();

        return $applications + $reports;
    }

    /**
     * Stuck rows (application + report) inside the scope, for the dashboard
     * list. Keeps the id sets so the render is one query per list.
     *
     * @return list<array{kind: string, id: int, student: string, company: string, business_days: int, href: string}>
     */
    public function stuckRows(VisibleTo $scope, int $limit = 10): array
    {
        $applications = $this->detector->stuckApplications();
        $reports = $this->detector->stuckReports();

        $applicationDays = $applications
            ->mapWithKeys(fn (array $row): array => [$row['application']->id => $row['business_days']])
            ->all();
        $reportDays = $reports
            ->mapWithKeys(fn (array $row): array => [$row['report']->id => $row['business_days']])
            ->all();

        $rows = [];

        if ($applicationDays !== []) {
            $scoped = $scope->applications()
                ->whereIn('id', array_keys($applicationDays))
                ->with(['student.user', 'companyPeriod.company'])
                ->orderBy('id')
                ->get();

            foreach ($scoped as $application) {
                $rows[] = [
                    'kind' => 'application',
                    'id' => $application->id,
                    'student' => $application->student->user->name,
                    'company' => $application->companyPeriod->company->name,
                    'business_days' => $applicationDays[$application->id],
                    'href' => route('applications.index'),
                ];
            }
        }

        if ($reportDays !== []) {
            $scoped = $scope->reports()
                ->whereIn('id', array_keys($reportDays))
                ->with(['application.student.user', 'application.companyPeriod.company'])
                ->orderBy('id')
                ->get();

            foreach ($scoped as $report) {
                $rows[] = [
                    'kind' => 'report',
                    'id' => $report->id,
                    'student' => $report->application->student->user->name,
                    'company' => $report->application->companyPeriod->company->name,
                    'business_days' => $reportDays[$report->id],
                    'href' => route('report.index'),
                ];
            }
        }

        return array_slice($rows, 0, $limit);
    }
}
