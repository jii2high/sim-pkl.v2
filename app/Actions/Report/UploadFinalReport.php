<?php

namespace App\Actions\Report;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\FileCategory;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportVersion;
use App\Services\Files\FileStore;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * BR-73, AC-55, AC-68, M6.1-1: the student's first final report (PDF only)
 * opens step 1. A report must already be `menunggu_unggah` (Bagian Akhir
 * marked); the five approval rows are created `waiting`.
 */
final class UploadFinalReport
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, UploadedFile $upload): ReportVersion
    {
        return DB::transaction(function () use ($application, $upload): ReportVersion {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::SedangPkl) {
                abort(409, 'Laporan final hanya bisa diunggah saat sedang PKL.');
            }

            $report = Report::query()->firstOrCreate(
                ['application_id' => $locked->id],
                ['status' => ReportStatus::MenungguBagianAkhir],
            );

            if ($report->status !== ReportStatus::MenungguUnggah) {
                abort(409, 'Tandai Bagian Akhir di menu Bimbingan sebelum mengunggah laporan final.');
            }

            $file = $this->files->store($upload, FileCategory::Laporan, $actor);

            $version = ReportVersion::create([
                'report_id' => $report->id,
                'version_no' => 1,
                'file_id' => $file->id,
                'sha256' => $file->sha256,
                'uploaded_by' => $actor->id,
                'uploaded_at' => now(),
            ]);

            $report->forceFill([
                'status' => ReportStatus::DalamPengesahan,
                'current_step' => ApprovalStep::GuruPembimbing,
            ])->save();

            foreach (ApprovalStep::cases() as $step) {
                ReportApproval::query()->firstOrCreate(
                    ['report_id' => $report->id, 'step_no' => $step->value],
                    ['status' => 'waiting'],
                );
            }

            $this->audit->log(
                action: 'report.uploaded',
                subjectType: Report::class,
                subjectId: $report->id,
                old: ['status' => ReportStatus::MenungguUnggah->value],
                new: [
                    'status' => ReportStatus::DalamPengesahan->value,
                    'version_no' => 1,
                    'sha256' => $file->sha256,
                ],
            );

            $this->notify->dispatch(
                'signature.step_waiting',
                $report,
                [
                    'major_head' => $this->recipients->majorHead($locked),
                    'principal' => $this->recipients->principal(),
                ],
                [
                    'title' => 'Laporan final menunggu tanda tangan',
                    'body' => 'Laporan final diunggah; rantai 5-TTD dimulai pada langkah Guru Pembimbing.',
                    'url' => route('report.index'),
                ],
            );

            return $version;
        }, 3);
    }
}
