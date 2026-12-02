<?php

namespace App\Actions\Supervision;

use App\Enums\ApplicationStatus;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\GuidanceEntry;
use App\Models\Report;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Student marks the Bagian Akhir after 4 replied interactions (BR-21, AC-26).
 * The report row starts here as `menunggu_unggah`; task 6.1 continues the same
 * row for uploads, versions, and signatures. A withdrawn student fails the
 * `sedang_pkl` guard and archived entries do not count (M5.3-1).
 */
final class MarkFinalPart
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application): Report
    {
        return DB::transaction(function () use ($application): Report {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::SedangPkl) {
                abort(422, 'Bagian Akhir hanya untuk siswa sedang PKL.');
            }

            $replied = GuidanceEntry::query()
                ->where('application_id', $locked->id)
                ->whereNull('archived_at')
                ->whereNotNull('replied_at')
                ->count();

            if ($replied < 4) {
                throw ValidationException::withMessages([
                    'final_part' => 'Bagian Akhir dapat ditandai setelah 4 interaksi bimbingan berbalas.',
                ]);
            }

            $report = Report::query()->firstOrCreate(
                ['application_id' => $locked->id],
                ['status' => ReportStatus::MenungguBagianAkhir],
            );

            $oldStatus = $report->status;

            $report->forceFill([
                'status' => ReportStatus::MenungguUnggah,
                'final_part_marked_at' => now(),
            ])->save();

            $this->audit->log(
                action: 'guidance.final_part_marked',
                subjectType: Report::class,
                subjectId: $report->id,
                old: ['status' => $oldStatus->value],
                new: [
                    'status' => ReportStatus::MenungguUnggah->value,
                    'replied_count' => $replied,
                ],
            );

            $this->notify->dispatch(
                'guidance.final_section_marked',
                $report,
                ['supervisor' => $this->recipients->supervisor($locked)],
                [
                    'title' => 'Bagian Akhir ditandai',
                    'body' => 'Siswa menandai Bagian Akhir; laporan final dapat diunggah.',
                    'url' => route('guidance.index'),
                ],
            );

            return $report;
        }, 3);
    }
}
