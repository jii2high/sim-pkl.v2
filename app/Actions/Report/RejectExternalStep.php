<?php

namespace App\Actions\Report;

use App\Actions\External\ExternalSignerResolver;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Models\ExternalPerson;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-26 for steps 3/4: the external signer rejects with a note of at least 10
 * characters, sending the report back to `menunggu_revisi` at the same step.
 */
final class RejectExternalStep
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly ExternalSignerResolver $resolver,
    ) {}

    public function handle(Report $report, int $step, ExternalPerson $person, string $note): Report
    {
        return DB::transaction(function () use ($report, $step, $person, $note): Report {
            $trimmed = trim($note);

            if (mb_strlen($trimmed) < 10) {
                throw ValidationException::withMessages([
                    'note' => 'Catatan penolakan minimal 10 karakter.',
                ]);
            }

            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            $target = ApprovalStep::tryFrom($step);

            if (! in_array($target, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
                abort(404);
            }

            if ($locked->current_step !== $target) {
                abort(409, 'Bukan langkah tanda tangan laporan saat ini.');
            }

            $expected = $this->resolver->forApplication($locked->application, $target);

            if (! $expected instanceof ExternalPerson || $expected->id !== $person->id) {
                abort(404);
            }

            $approval = ReportApproval::query()
                ->where('report_id', $locked->id)
                ->where('step_no', $target->value)
                ->lockForUpdate()
                ->firstOrFail();

            $approval->forceFill([
                'status' => 'rejected',
                'method' => null,
                'signed_version_id' => null,
                'latest_note' => $trimmed,
            ])->save();

            ReportApprovalEvent::query()->create([
                'report_id' => $locked->id,
                'step_no' => $target->value,
                'event_type' => 'rejected',
                'method' => 'digital',
                'signer_external_person_id' => $person->id,
                'note' => $trimmed,
                'occurred_at' => now(),
            ]);

            $locked->forceFill([
                'status' => ReportStatus::MenungguRevisi,
                'current_step' => $target,
            ])->save();

            $this->audit->log(
                action: 'report.step_rejected',
                subjectType: Report::class,
                subjectId: $locked->id,
                new: ['step_no' => $target->value, 'signer_external_person_id' => $person->id],
                reason: $trimmed,
            );

            $this->notify->dispatch(
                'signature.rejected',
                $locked,
                [
                    'student' => $this->recipients->student($locked->application),
                    'supervisor' => $this->recipients->supervisor($locked->application),
                ],
                [
                    'title' => 'Laporan perlu revisi',
                    'body' => 'Laporan ditolak pada langkah eksternal '.$target->value.'.',
                    'url' => route('report.index'),
                ],
            );

            return $locked;
        }, 3);
    }
}
