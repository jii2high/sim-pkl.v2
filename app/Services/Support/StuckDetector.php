<?php

namespace App\Services\Support;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\GuidanceEntry;
use App\Models\Major;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\Settings\SettingsRepository;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * BR-22, TRD §14.2: finds the applications, reports, guidance entries, external
 * signing steps, and industry-assessment groups that have not moved within the
 * configured business-day windows. All thresholds use {@see BusinessDays}; there
 * is no raw SQL, so the counts match the database on any dataset (M8.3-1).
 *
 * The pure date helpers (`exceedsStuckDays`, `reachesThreeBusinessDays`,
 * `windowOpenedOn`, `linkReminderDue`) take an explicit "now" so they can be
 * unit-tested without a database.
 */
final class StuckDetector
{
    private const THIRD_DAY = 3;

    private const LINK_REMINDER_DAYS = 7;

    public function __construct(
        private readonly BusinessDays $days,
        private readonly SettingsRepository $settings,
        private readonly IndustryAssessmentGroups $industries,
    ) {}

    public function stuckDays(): int
    {
        return max(1, $this->settings->int('stuck_days'));
    }

    /**
     * Applications whose last history is older than `settings.stuck_days`
     * business days; drafts are not yet in the flow and inactive applications
     * are closed, so neither is reported (BR-22(d)).
     *
     * @return Collection<int, array{application: Application, since: Carbon, business_days: int}>
     */
    public function stuckApplications(): Collection
    {
        $threshold = $this->stuckDays();
        $now = Carbon::now('Asia/Jakarta');

        return Application::query()
            ->whereNotIn('status', [
                ...ApplicationStatus::inactiveValues(),
                ApplicationStatus::Draft->value,
            ])
            ->with(['student.user', 'companyPeriod.company', 'major', 'classroom'])
            ->withMax('histories', 'created_at')
            ->get()
            ->map(function (Application $application) use ($now): ?array {
                $raw = $application->histories_max_created_at
                    ?? $application->submitted_at
                    ?? $application->created_at;

                if ($raw === null) {
                    return null;
                }

                $since = Carbon::parse($raw);

                return [
                    'application' => $application,
                    'since' => $since,
                    'business_days' => $this->days->diffInBusinessDays($since, $now),
                ];
            })
            ->filter(fn (?array $row): bool => $row !== null
                && $this->exceedsStuckDays($row['since'], $now, $threshold))
            ->values();
    }

    /**
     * Reports still in the approval chain whose last approval event is older
     * than `settings.stuck_days` business days (BR-22(d)).
     *
     * @return Collection<int, array{report: Report, since: Carbon, business_days: int}>
     */
    public function stuckReports(): Collection
    {
        $threshold = $this->stuckDays();
        $now = Carbon::now('Asia/Jakarta');

        return Report::query()
            ->whereIn('status', [
                ReportStatus::MenungguUnggah->value,
                ReportStatus::DalamPengesahan->value,
                ReportStatus::MenungguRevisi->value,
            ])
            ->with([
                'application.student.user',
                'application.companyPeriod.company',
                'application.major',
                'application.classroom',
                'versions',
            ])
            ->withMax('approvalEvents', 'occurred_at')
            ->get()
            ->map(function (Report $report) use ($now): ?array {
                $raw = $report->approval_events_max_occurred_at
                    ?? $report->versions->max('created_at')
                    ?? $report->created_at;

                if ($raw === null) {
                    return null;
                }

                $since = Carbon::parse($raw);

                return [
                    'report' => $report,
                    'since' => $since,
                    'business_days' => $this->days->diffInBusinessDays($since, $now),
                ];
            })
            ->filter(fn (?array $row): bool => $row !== null
                && $this->exceedsStuckDays($row['since'], $now, $threshold))
            ->values();
    }

    /**
     * Guidance entries the teacher has not answered for at least three business
     * days (BR-22(a)).
     *
     * @return Collection<int, array{entry: GuidanceEntry, since: Carbon, business_days: int}>
     */
    public function stuckGuidance(): Collection
    {
        $now = Carbon::now('Asia/Jakarta');

        return GuidanceEntry::query()
            ->whereNull('replied_at')
            ->whereNull('archived_at')
            ->with([
                'application.student.user',
                'application.companyPeriod.company',
                'application.major',
            ])
            ->get()
            ->map(fn (GuidanceEntry $entry): array => [
                'entry' => $entry,
                'since' => $entry->uploaded_at,
                'business_days' => $this->days->diffInBusinessDays($entry->uploaded_at, $now),
            ])
            ->filter(fn (array $row): bool => $this->reachesThreeBusinessDays($row['since'], $now))
            ->values();
    }

    /**
     * External signing steps (3 and 4) waiting at least three business days
     * since the previous step was signed — or since the last reminder, so the
     * reminder repeats every three business days (BR-22(b)).
     *
     * @return Collection<int, array{report: Report, approval: ReportApproval, since: Carbon, business_days: int}>
     */
    public function stuckExternalSteps(): Collection
    {
        $now = Carbon::now('Asia/Jakarta');

        return Report::query()
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->whereIn('current_step', [
                ApprovalStep::PembimbingIndustri->value,
                ApprovalStep::KepalaIndustri->value,
            ])
            ->with([
                'approvals.signerExternalPerson',
                'application.student.user',
                'application.companyPeriod.company',
                'application.major',
            ])
            ->get()
            ->map(function (Report $report) use ($now): ?array {
                $step = $report->current_step;

                if (! $step instanceof ApprovalStep) {
                    return null;
                }

                $approval = $report->approvals->first(
                    fn (ReportApproval $row): bool => $row->step_no->value === $step->value,
                );

                if (! $approval instanceof ReportApproval) {
                    return null;
                }

                $previousSignedAt = $report->approvals
                    ->first(fn (ReportApproval $row): bool => $row->step_no->value === $step->value - 1)
                    ?->signed_at;

                // The step waits since the previous signature; the three-day
                // resend cadence is enforced by `last_reminded_at` in the
                // sender, so the Hubin list keeps showing it.
                $since = $previousSignedAt
                    ?? $report->final_part_marked_at
                    ?? $report->created_at;

                if ($since === null) {
                    return null;
                }

                return [
                    'report' => $report,
                    'approval' => $approval,
                    'since' => Carbon::parse($since),
                    'business_days' => $this->days->diffInBusinessDays($since, $now),
                ];
            })
            ->filter(fn (?array $row): bool => $row !== null
                && $this->reachesThreeBusinessDays($row['since'], $now))
            ->values();
    }

    /**
     * Industry-assessment groups whose H-1-month window opens today (BR-42,
     * BR-22(c)). The daily scheduler sends this once, on the opening day.
     *
     * @return Collection<int, array{period: CompanyPeriod, major: Major, latest_end: Carbon, window_start: Carbon}>
     */
    public function windowOpenedGroups(): Collection
    {
        $now = Carbon::now('Asia/Jakarta');

        return $this->industryGroups()
            ->filter(fn (array $group): bool => $this->windowOpenedOn($group['window_start'], $now))
            ->values();
    }

    /**
     * Groups inside the window that still have no active link, from H-7 before
     * the latest PKL end date (BR-22(c)).
     *
     * @return Collection<int, array{period: CompanyPeriod, major: Major, latest_end: Carbon, window_start: Carbon}>
     */
    public function industryGroupsNeedingLink(): Collection
    {
        $now = Carbon::now('Asia/Jakarta');

        return $this->industryGroups()
            ->filter(fn (array $group): bool => $now->greaterThanOrEqualTo($group['window_start'])
                && $this->linkReminderDue($group['latest_end'], $now)
                && ! $this->industries->hasActiveLink($group['period'], $group['major']))
            ->values();
    }

    /**
     * @return Collection<int, array{period: CompanyPeriod, major: Major, latest_end: Carbon, window_start: Carbon}>
     */
    private function industryGroups(): Collection
    {
        $applications = Application::query()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->whereNotNull('end_date')
            ->with(['companyPeriod', 'major'])
            ->get(['company_period_id', 'major_id', 'end_date']);

        return $applications
            ->groupBy(fn (Application $application): string => $application->company_period_id.':'.$application->major_id)
            ->map(function (Collection $members): ?array {
                $first = $members->first();

                if (! $first instanceof Application || ! $first->companyPeriod instanceof CompanyPeriod || ! $first->major instanceof Major) {
                    return null;
                }

                $latest = $members
                    ->map(fn (Application $application): string => $application->end_date->toDateString())
                    ->max();

                if ($latest === null) {
                    return null;
                }

                $latestEnd = Carbon::parse($latest, 'Asia/Jakarta');
                $windowStart = $this->industries->windowStart($first->companyPeriod, $first->major);

                if ($windowStart === null) {
                    return null;
                }

                return [
                    'period' => $first->companyPeriod,
                    'major' => $first->major,
                    'latest_end' => $latestEnd,
                    'window_start' => $windowStart,
                ];
            })
            ->filter()
            ->values();
    }

    public function exceedsStuckDays(CarbonInterface|string $since, CarbonInterface|string $now, int $threshold): bool
    {
        return $this->days->diffInBusinessDays($since, $now) > $threshold;
    }

    public function reachesThreeBusinessDays(CarbonInterface|string $since, CarbonInterface|string $now): bool
    {
        return $this->days->diffInBusinessDays($since, $now) >= self::THIRD_DAY;
    }

    public function windowOpenedOn(CarbonInterface|string $windowStart, CarbonInterface|string $now): bool
    {
        return Carbon::parse($windowStart)->isSameDay(Carbon::parse($now));
    }

    public function linkReminderDue(CarbonInterface|string $latestEnd, CarbonInterface|string $now): bool
    {
        return Carbon::parse($now)->greaterThanOrEqualTo(
            Carbon::parse($latestEnd)->subDays(self::LINK_REMINDER_DAYS),
        );
    }
}
