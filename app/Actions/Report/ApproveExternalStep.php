<?php

namespace App\Actions\Report;

use App\Actions\External\ExternalSignerResolver;
use App\Actions\External\IssueSigningLinkForStep;
use App\Enums\ApprovalStep;
use App\Models\ExternalPerson;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use App\Models\ReportVersion;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Signers\ReportSignerScope;
use App\Services\Signers\SignerUniquenessGuard;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Steps 3/4 signed from the external portal. Same chain rules as the internal
 * steps (BR-25, BR-31), but the signer is an external person and must be the
 * resolved contact for the report's company.
 */
final class ApproveExternalStep
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly SignerUniquenessGuard $signers,
        private readonly ReportSignerScope $signerScope,
        private readonly ExternalSignerResolver $resolver,
        private readonly IssueSigningLinkForStep $issueNext,
    ) {}

    public function handle(Report $report, int $step, ExternalPerson $person): Report
    {
        return DB::transaction(function () use ($report, $step, $person): Report {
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

            $this->assertPreviousApproved($locked, $target);

            $approval = ReportApproval::query()
                ->where('report_id', $locked->id)
                ->where('step_no', $target->value)
                ->lockForUpdate()
                ->firstOrFail();

            if ($approval->status !== 'waiting') {
                abort(409, 'Langkah ini sudah ditandatangani.');
            }

            $this->signers->assertCanSign($this->signerScope, $locked->id, $person->id, $target->value);

            $version = ReportVersion::query()
                ->where('report_id', $locked->id)
                ->orderByDesc('version_no')
                ->firstOrFail();

            $approval->forceFill([
                'status' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'signer_external_person_id' => $person->id,
                'signed_at' => now(),
                'latest_note' => null,
            ])->save();

            ReportApprovalEvent::query()->create([
                'report_id' => $locked->id,
                'step_no' => $target->value,
                'event_type' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'signer_external_person_id' => $person->id,
                'occurred_at' => now(),
            ]);

            $next = ApprovalStep::from($target->value + 1);
            $locked->forceFill(['current_step' => $next->value])->save();

            $this->audit->log(
                action: 'report.step_approved',
                subjectType: Report::class,
                subjectId: $locked->id,
                new: [
                    'step_no' => $target->value,
                    'signed_version_no' => $version->version_no,
                    'signer_external_person_id' => $person->id,
                ],
            );

            $this->issueNext->handle($locked, $next);
            $this->notifyWaiting($locked, $next);

            return $locked;
        }, 3);
    }

    private function assertPreviousApproved(Report $report, ApprovalStep $step): void
    {
        $approved = ReportApproval::query()
            ->where('report_id', $report->id)
            ->where('step_no', $step->value - 1)
            ->where('status', 'approved')
            ->exists();

        if (! $approved) {
            abort(409, 'Langkah sebelumnya belum ditandatangani.');
        }
    }

    private function notifyWaiting(Report $report, ApprovalStep $next): void
    {
        if (in_array($next, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
            return;
        }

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
    }
}
