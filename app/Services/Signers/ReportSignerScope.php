<?php

namespace App\Services\Signers;

use App\Enums\ApprovalStep;
use App\Models\ReportApproval;
use Illuminate\Database\Eloquent\Builder;

/**
 * BR-28 for the 5-TTD chain (M6.4-1). Only approved rows count as a signature;
 * internal steps 1/2/5 are signed by a user, external steps 3/4 by an external
 * person. Hubin's exception lives on the approval row of the granted step.
 */
final class ReportSignerScope implements SignerUniquenessScope
{
    public function alreadySigned(int $subjectId, int $signerId, ?int $step): bool
    {
        $external = in_array($step, [
            ApprovalStep::PembimbingIndustri->value,
            ApprovalStep::KepalaIndustri->value,
        ], true);

        return ReportApproval::query()
            ->where('report_id', $subjectId)
            ->where('status', 'approved')
            ->where('step_no', '!=', $step)
            ->when(
                $external,
                fn (Builder $query): Builder => $query->where('signer_external_person_id', $signerId),
                fn (Builder $query): Builder => $query->where('signer_user_id', $signerId),
            )
            ->exists();
    }

    public function exceptionRecorded(int $subjectId, int $signerId, ?int $step): bool
    {
        if ($step === null) {
            return false;
        }

        return ReportApproval::query()
            ->where('report_id', $subjectId)
            ->where('step_no', $step)
            ->whereNotNull('same_signer_exception_by')
            ->exists();
    }
}
