<?php

namespace App\Actions\Report;

use App\Actions\External\IssueSigningLinkForStep;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use App\Models\ReportVersion;
use App\Models\User;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Signers\ReportSignerScope;
use App\Services\Signers\SignerUniquenessGuard;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * BR-25, BR-72, AC-29, AC-54, M6.2-1: one internal signature step. The actor
 * re-enters their password, the step must be the current one and every earlier
 * step approved, and step 5 finishes the chain (`legit`). No step ever moves
 * backwards (BR-31).
 */
final class ApproveStep
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly SignerUniquenessGuard $signers,
        private readonly ReportSignerScope $signerScope,
        private readonly IssueSigningLinkForStep $issueNext,
    ) {}

    public function handle(Report $report, int $step, string $currentPassword): Report
    {
        return DB::transaction(function () use ($report, $step, $currentPassword): Report {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $this->assertPassword($actor, $currentPassword);

            $locked = Report::query()->lockForUpdate()->findOrFail($report->id);

            $target = ApprovalStep::tryFrom($step);
            abort_if($target === null, 404);

            if ($locked->current_step !== $target) {
                abort(409, 'Bukan langkah tanda tangan laporan saat ini.');
            }

            $this->assertPreviousApproved($locked, $target);

            $approval = ReportApproval::query()
                ->where('report_id', $locked->id)
                ->where('step_no', $target->value)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approval->status !== 'waiting') {
                abort(409, 'Langkah ini sudah ditandatangani.');
            }

            $this->signers->assertCanSign($this->signerScope, $locked->id, $actor->id, $target->value);

            $version = ReportVersion::query()
                ->where('report_id', $locked->id)
                ->orderByDesc('version_no')
                ->firstOrFail();

            $approval->forceFill([
                'status' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'signer_user_id' => $actor->id,
                'signed_at' => now(),
                'latest_note' => null,
            ])->save();

            ReportApprovalEvent::query()->create([
                'report_id' => $locked->id,
                'step_no' => $target->value,
                'event_type' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'actor_user_id' => $actor->id,
                'occurred_at' => now(),
            ]);

            $next = ApprovalStep::tryFrom($target->value + 1);

            if ($next instanceof ApprovalStep) {
                $locked->forceFill(['current_step' => $next])->save();
                $this->issueNext->handle($locked, $next, $actor);
            } else {
                $locked->forceFill([
                    'status' => ReportStatus::Legit,
                    'legit_at' => now(),
                ])->save();
            }

            $this->audit->log(
                action: 'report.step_approved',
                subjectType: Report::class,
                subjectId: $locked->id,
                new: [
                    'step_no' => $target->value,
                    'signed_version_no' => $version->version_no,
                ],
            );

            $this->notifyStep($locked, $next);

            return $locked;
        }, 3);
    }

    private function assertPassword(User $actor, string $currentPassword): void
    {
        if (! Hash::check($currentPassword, (string) $actor->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi tidak sesuai.',
            ]);
        }
    }

    private function assertPreviousApproved(Report $report, ApprovalStep $step): void
    {
        if ($step->value === 1) {
            return;
        }

        $approved = ReportApproval::query()
            ->where('report_id', $report->id)
            ->where('step_no', $step->value - 1)
            ->where('status', 'approved')
            ->exists();

        if (! $approved) {
            abort(409, 'Langkah sebelumnya belum ditandatangani.');
        }
    }

    private function notifyStep(Report $report, ?ApprovalStep $next): void
    {
        if ($next instanceof ApprovalStep) {
            $this->notify->dispatch(
                'signature.step_waiting',
                $report,
                [
                    'major_head' => $this->recipients->majorHead($report->application),
                    'principal' => $this->recipients->principal(),
                ],
                [
                    'title' => 'Laporan menunggu tanda tangan',
                    'body' => 'Laporan lanjut ke langkah '.$next->value.'.',
                    'url' => route('report.index'),
                ],
            );

            return;
        }

        $this->notify->dispatch(
            'report.legit',
            $report,
            [
                'student' => $this->recipients->student($report->application),
                'major_head' => $this->recipients->majorHead($report->application),
            ],
            [
                'title' => 'Laporan sah',
                'body' => 'Seluruh 5-TTD selesai; laporan dinyatakan sah.',
                'url' => route('report.index'),
            ],
        );
    }
}
