<?php

namespace App\Services\Signers;

use App\Models\ApplicationHistory;

/**
 * BR-28 for the application gates (M3/M5): the two approvals live as history
 * rows, and Hubin's exception is a `signer_exception_granted` row whose
 * metadata names the signer.
 */
final class ApplicationSignerScope implements SignerUniquenessScope
{
    public function alreadySigned(int $subjectId, int $signerId, ?int $step): bool
    {
        return ApplicationHistory::query()
            ->where('application_id', $subjectId)
            ->whereIn('action', ['kaprog_approved', 'walas_approved'])
            ->where('actor_user_id', $signerId)
            ->exists();
    }

    public function exceptionRecorded(int $subjectId, int $signerId, ?int $step): bool
    {
        return ApplicationHistory::query()
            ->where('application_id', $subjectId)
            ->where('action', 'signer_exception_granted')
            ->get(['metadata'])
            ->contains(
                fn (ApplicationHistory $history): bool => (int) ($history->metadata['signer_user_id'] ?? 0) === $signerId,
            );
    }
}
