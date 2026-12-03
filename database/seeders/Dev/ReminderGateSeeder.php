<?php

namespace Database\Seeders\Dev;

use App\Enums\ApplicationStatus;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\GuidanceEntry;
use App\Models\Report;
use App\Services\Support\BusinessDays;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Collection;

/**
 * Local-only data for the M8.2 reminder gate. Builds on the M8.1 world and ages
 * one guidance thread, one external signing step, and two industry groups so the
 * stuck lists and the reminders have something to show.
 */
class ReminderGateSeeder extends OrderedSeeder
{
    public int $priority = 237;

    public function run(): void
    {
        $this->call(CompletionLetterGateSeeder::class);

        $days = app(BusinessDays::class);

        GuidanceEntry::query()
            ->whereNull('replied_at')
            ->whereNull('archived_at')
            ->orderBy('id')
            ->first()
            ?->forceFill(['uploaded_at' => $days->addBusinessDays(now(), -5)])
            ->save();

        $report = Report::query()
            ->where('status', ReportStatus::DalamPengesahan->value)
            ->orderBy('id')
            ->first();

        if ($report instanceof Report) {
            $report->forceFill(['current_step' => 3])->save();
            $report->approvals()->where('step_no', 3)->update([
                'status' => 'waiting',
                'signed_at' => null,
                'signer_user_id' => null,
            ]);
            $report->approvals()->where('step_no', 2)->update([
                'signed_at' => $days->addBusinessDays(now(), -5),
            ]);
        }

        $groups = Application::query()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Application $application): string => $application->company_period_id.':'.$application->major_id)
            ->values();

        $this->setEndDate($groups->get(0), 7);
        $this->setEndDate($groups->get(1), 30);
    }

    /**
     * @param  Collection<int, Application>|null  $members
     */
    private function setEndDate(?Collection $members, int $days): void
    {
        if ($members === null || $members->isEmpty()) {
            return;
        }

        $end = now()->addDays($days)->toDateString();

        foreach ($members as $application) {
            $application->forceFill(['end_date' => $end])->save();
        }
    }
}
