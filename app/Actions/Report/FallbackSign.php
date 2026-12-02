<?php

namespace App\Actions\Report;

use App\Actions\External\ExternalSignerResolver;
use App\Actions\External\IssueSigningLinkForStep;
use App\Enums\ApprovalStep;
use App\Enums\FileCategory;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use App\Models\ReportVersion;
use App\Services\Files\FileStore;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-29, AC-31: Hubin signs an external step on the signer's behalf with a
 * mandatory reason and wet-signature proof. The step is `method = fallback`,
 * attributed to the resolved signer, and audited.
 */
final class FallbackSign
{
    public function __construct(
        private readonly FileStore $files,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly ExternalSignerResolver $resolver,
        private readonly IssueSigningLinkForStep $issueNext,
    ) {}

    public function handle(Report $report, int $step, string $reason, UploadedFile $proof): Report
    {
        return DB::transaction(function () use ($report, $step, $reason, $proof): Report {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $trimmed = trim($reason);

            if (mb_strlen($trimmed) < 5) {
                throw ValidationException::withMessages([
                    'reason' => 'Alasan fallback wajib diisi minimal 5 karakter.',
                ]);
            }

            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            $target = ApprovalStep::tryFrom($step);

            if (! in_array($target, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
                abort(422, 'Fallback hanya untuk langkah penanda tangan eksternal.');
            }

            if ($locked->current_step !== $target) {
                abort(409, 'Bukan langkah tanda tangan laporan saat ini.');
            }

            $approval = ReportApproval::query()
                ->where('report_id', $locked->id)
                ->where('step_no', $target->value)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approval->status !== 'waiting') {
                abort(409, 'Langkah ini sudah ditandatangani.');
            }

            $signer = $approval->signer_external_person_id
                ?? $this->resolver->forApplication($locked->application, $target)?->id;

            $file = $this->files->store($proof, FileCategory::BuktiTtdBasah, $actor);

            $version = ReportVersion::query()
                ->where('report_id', $locked->id)
                ->orderByDesc('version_no')
                ->firstOrFail();

            $approval->forceFill([
                'status' => 'approved',
                'method' => 'fallback',
                'signed_version_id' => $version->id,
                'signer_external_person_id' => $signer,
                'signed_at' => now(),
                'latest_note' => $trimmed,
            ])->save();

            ReportApprovalEvent::query()->create([
                'report_id' => $locked->id,
                'step_no' => $target->value,
                'event_type' => 'approved',
                'method' => 'fallback',
                'signed_version_id' => $version->id,
                'actor_user_id' => $actor->id,
                'signer_external_person_id' => $signer,
                'proof_file_id' => $file->id,
                'note' => $trimmed,
                'occurred_at' => now(),
            ]);

            $next = ApprovalStep::from($target->value + 1);
            $locked->forceFill(['current_step' => $next->value])->save();

            $this->audit->log(
                action: 'report.fallback_signed',
                subjectType: Report::class,
                subjectId: $locked->id,
                new: [
                    'step_no' => $target->value,
                    'proof_file_id' => $file->id,
                    'signer_external_person_id' => $signer,
                ],
                reason: $trimmed,
            );

            $this->issueNext->handle($locked, $next, $actor);

            if (! in_array($next, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
                $this->notify->dispatch(
                    'signature.step_waiting',
                    $locked,
                    [
                        'major_head' => $this->recipients->majorHead($locked->application),
                        'principal' => $this->recipients->principal(),
                    ],
                    [
                        'title' => 'Laporan menunggu tanda tangan',
                        'body' => 'Laporan lanjut ke langkah '.$next->value.'.',
                        'url' => route('report.index'),
                    ],
                );
            }

            return $locked;
        }, 3);
    }
}
