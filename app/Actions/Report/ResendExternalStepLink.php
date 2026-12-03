<?php

namespace App\Actions\Report;

use App\Actions\External\IssueSigningLinkForStep;
use App\Enums\ApprovalStep;
use App\Models\Report;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-22(b): Hubin may resend an external signing link with one click. The
 * plaintext token is not stored, so the link is re-issued (the old one is
 * revoked) and the signer gets a fresh email; the manual resend is audited.
 */
final class ResendExternalStepLink
{
    public function __construct(
        private readonly IssueSigningLinkForStep $issue,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @throws ValidationException
     */
    public function handle(Report $report, User $actor): void
    {
        $step = $report->current_step;

        if (! $step instanceof ApprovalStep
            || ! in_array($step, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
            throw ValidationException::withMessages([
                'report' => 'Laporan ini tidak sedang menunggu tanda tangan eksternal.',
            ]);
        }

        DB::transaction(function () use ($report, $step, $actor): void {
            $this->issue->handle($report, $step, $actor, reason: 'Pengingat manual Hubin');

            $this->audit->log(
                action: 'report.external_step.resent',
                subjectType: Report::class,
                subjectId: $report->id,
                new: ['step_no' => $step->value],
                reason: 'Pengingat manual Hubin',
            );
        });
    }
}
