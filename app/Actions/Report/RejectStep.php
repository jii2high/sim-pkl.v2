<?php

namespace App\Actions\Report;

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-26: a reject needs a note of at least 10 characters and sends the process
 * to `menunggu_revisi` at the same step; the student then uploads a new version.
 */
final class RejectStep
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Report $report, int $step, string $note): Report
    {
        return DB::transaction(function () use ($report, $step, $note): Report {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $trimmed = trim($note);

            if (mb_strlen($trimmed) < 10) {
                throw ValidationException::withMessages([
                    'note' => 'Catatan penolakan minimal 10 karakter.',
                ]);
            }

            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            $target = ApprovalStep::tryFrom($step);
            abort_if($target === null, 404);

            if ($locked->current_step !== $target) {
                abort(409, 'Bukan langkah tanda tangan laporan saat ini.');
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
                'actor_user_id' => $actor->id,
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
                new: ['step_no' => $target->value],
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
                    'body' => 'Laporan ditolak pada langkah '.$target->value.'.',
                    'url' => route('report.index'),
                ],
            );

            return $locked;
        }, 3);
    }
}
