<?php

namespace App\Actions\Report;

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
 * BR-26, AC-04, M6.1-1: after a reject the student uploads a new PDF version
 * and the chain returns to the rejecting step; earlier approved steps stay
 * valid. There is no rollback (BR-31).
 */
final class UploadRevision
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

            $report = Report::query()
                ->where('application_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if (! $report instanceof Report || $report->status !== ReportStatus::MenungguRevisi) {
                abort(409, 'Revisi hanya bisa diunggah saat laporan menunggu revisi.');
            }

            $step = $report->current_step;

            if (! $step instanceof ApprovalStep) {
                abort(409, 'Langkah pengesahan laporan tidak diketahui.');
            }

            $file = $this->files->store($upload, FileCategory::Laporan, $actor);

            $nextNo = (int) ReportVersion::query()->where('report_id', $report->id)->max('version_no') + 1;

            $version = ReportVersion::create([
                'report_id' => $report->id,
                'version_no' => $nextNo,
                'file_id' => $file->id,
                'sha256' => $file->sha256,
                'uploaded_by' => $actor->id,
                'uploaded_at' => now(),
            ]);

            // The rejecting step returns to waiting so its signer re-signs the
            // new version; the earlier approved steps are untouched (BR-26).
            ReportApproval::query()
                ->where('report_id', $report->id)
                ->where('step_no', $step->value)
                ->update([
                    'status' => 'waiting',
                    'method' => null,
                    'signed_version_id' => null,
                    'signer_user_id' => null,
                    'signer_external_person_id' => null,
                    'signed_at' => null,
                    'updated_at' => now(),
                ]);

            $report->forceFill([
                'status' => ReportStatus::DalamPengesahan,
            ])->save();

            $this->audit->log(
                action: 'report.revision_uploaded',
                subjectType: Report::class,
                subjectId: $report->id,
                old: ['status' => ReportStatus::MenungguRevisi->value],
                new: [
                    'status' => ReportStatus::DalamPengesahan->value,
                    'version_no' => $nextNo,
                    'step_no' => $step->value,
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
                    'title' => 'Revisi laporan menunggu tanda tangan ulang',
                    'body' => 'Siswa mengunggah revisi; rantai kembali ke langkah yang menolak.',
                    'url' => route('report.index'),
                ],
            );

            return $version;
        }, 3);
    }
}
