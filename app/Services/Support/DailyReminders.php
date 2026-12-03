<?php

namespace App\Services\Support;

use App\Actions\External\IssueSigningLinkForStep;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\GuidanceEntry;
use App\Models\Major;
use App\Models\ReportApproval;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * BR-22, TRD §13.3: one daily pass at 07:00 WIB. Each reminder updates the
 * subject's `last_reminded_at` and only notifies when that `UPDATE ... WHERE`
 * affects the row, so running twice on the same day never double-sends
 * (M8.2-1). Guidance and external reminders then repeat every three business
 * days; the industry window is sent on its opening day.
 */
final class DailyReminders
{
    private const THIRD_DAY = 3;

    public function __construct(
        private readonly StuckDetector $detector,
        private readonly BusinessDays $days,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly IssueSigningLinkForStep $issueLink,
    ) {}

    /**
     * @return array{guidance: int, external: int, industry_window: int, industry_link: int, flow: int}
     */
    public function run(): array
    {
        return [
            'guidance' => $this->remindGuidance(),
            'external' => $this->remindExternalSteps(),
            'industry_window' => $this->remindIndustryWindow(),
            'industry_link' => $this->remindIndustryLink(),
            'flow' => $this->remindFlow(),
        ];
    }

    private function remindGuidance(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $sent = 0;

        foreach ($this->detector->stuckGuidance() as $row) {
            $entry = $row['entry'];

            if (! $this->dueForRepeat($entry->last_reminded_at, $now)) {
                continue;
            }

            $teachers = $this->recipients->supervisor($entry->application);

            if ($teachers->isEmpty()) {
                continue;
            }

            if (! $this->markReminded(GuidanceEntry::class, $entry->id, $now)) {
                continue;
            }

            $this->notify->dispatch('guidance.teacher_inactive', $entry, [
                'supervisor' => $teachers,
            ], [
                'title' => 'Bimbingan belum direspons',
                'body' => 'Ada berkas bimbingan yang belum diberi umpan balik lebih dari 3 hari kerja.',
                'url' => route('guidance.index'),
            ]);

            $sent++;
        }

        return $sent;
    }

    private function remindExternalSteps(): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $hubin = $this->recipients->hubin();
        $sent = 0;

        foreach ($this->detector->stuckExternalSteps() as $row) {
            $approval = $row['approval'];
            $report = $row['report'];

            if (! $this->dueForRepeat($approval->last_reminded_at, $now)) {
                continue;
            }

            if (! $this->markReminded(ReportApproval::class, $approval->id, $now)) {
                continue;
            }

            // The plaintext token is never stored, so the reminder re-issues the
            // link; the old link is revoked and its session closes (BR-49).
            $this->issueLink->handle($report, $report->current_step);

            if ($hubin->isNotEmpty()) {
                $this->notify->dispatch('signature.external_stuck', $report, [
                    'hubin' => $hubin,
                ], [
                    'title' => 'Step eksternal macet',
                    'body' => 'Penanda tangan industri belum merespons lebih dari 3 hari kerja; tautan baru sudah dikirim.',
                    'url' => route('tindak-lanjut.index'),
                ]);
            }

            $sent++;
        }

        return $sent;
    }

    private function remindIndustryWindow(): int
    {
        $sent = 0;

        foreach ($this->detector->windowOpenedGroups() as $group) {
            $teachers = $this->groupSupervisors($group['period'], $group['major']);

            if ($teachers->isEmpty()) {
                continue;
            }

            $this->notify->dispatch('industry.window_opened', $group['period'], [
                'supervisor' => $teachers,
            ], [
                'title' => 'Jendela penilaian industri terbuka',
                'body' => "Penilaian industri {$group['period']->company->name} · {$group['major']->name} sudah dapat dibuat tautannya.",
                'url' => route('assessment.index'),
            ]);

            $sent++;
        }

        return $sent;
    }

    private function remindIndustryLink(): int
    {
        $sent = 0;

        foreach ($this->detector->industryGroupsNeedingLink() as $group) {
            $teachers = $this->groupSupervisors($group['period'], $group['major']);

            if ($teachers->isEmpty()) {
                continue;
            }

            $this->notify->dispatch('industry.link_reminder', $group['period'], [
                'supervisor' => $teachers,
            ], [
                'title' => 'Tautan penilaian industri belum dibuat',
                'body' => "Tautan penilaian industri {$group['period']->company->name} · {$group['major']->name} belum dibuat, PKL berakhir {$group['latest_end']->translatedFormat('j F Y')}.",
                'url' => route('assessment.index'),
            ]);

            $sent++;
        }

        return $sent;
    }

    private function remindFlow(): int
    {
        /** @var array<int, array{user: User, applications: int, reports: int, subject: Model}> $digests */
        $digests = [];

        foreach ($this->detector->stuckApplications() as $row) {
            $application = $row['application'];

            foreach ($this->recipients->majorHead($application) as $kaprog) {
                $digests[$kaprog->id] ??= ['user' => $kaprog, 'applications' => 0, 'reports' => 0, 'subject' => $application];
                $digests[$kaprog->id]['applications']++;
            }
        }

        foreach ($this->detector->stuckReports() as $row) {
            $report = $row['report'];

            foreach ($this->recipients->majorHead($report->application) as $kaprog) {
                $digests[$kaprog->id] ??= ['user' => $kaprog, 'applications' => 0, 'reports' => 0, 'subject' => $report];
                $digests[$kaprog->id]['reports']++;
            }
        }

        $sent = 0;

        foreach ($digests as $digest) {
            $this->notify->dispatch('flow.stuck', $digest['subject'], [
                'major_head' => [$digest['user']],
            ], [
                'title' => 'Pengajuan atau laporan macet',
                'body' => "{$digest['applications']} pengajuan dan {$digest['reports']} laporan belum berpindah status.",
                'url' => route('applications.index'),
            ]);

            $sent++;
        }

        return $sent;
    }

    /**
     * A repeat is due when the subject was never reminded, or when three
     * business days have passed since the last reminder.
     */
    private function dueForRepeat(CarbonInterface|string|null $lastRemindedAt, CarbonInterface|string $now): bool
    {
        return $lastRemindedAt === null
            || $this->days->diffInBusinessDays($lastRemindedAt, $now) >= self::THIRD_DAY;
    }

    /**
     * @param  class-string  $model
     */
    private function markReminded(string $model, int $id, Carbon $now): bool
    {
        $updated = $model::query()
            ->whereKey($id)
            ->where(fn ($query) => $query
                ->whereNull('last_reminded_at')
                ->orWhere('last_reminded_at', '<', $now->copy()->startOfDay()))
            ->update(['last_reminded_at' => $now]);

        return $updated === 1;
    }

    /**
     * @return Collection<int, User>
     */
    private function groupSupervisors(CompanyPeriod $period, Major $major): Collection
    {
        $applicationIds = Application::query()
            ->where('company_period_id', $period->id)
            ->where('major_id', $major->id)
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->pluck('id');

        $teacherIds = SupervisorAssignment::query()
            ->whereIn('application_id', $applicationIds)
            ->whereNull('ended_at')
            ->pluck('teacher_user_id');

        return User::query()
            ->whereIn('id', $teacherIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
