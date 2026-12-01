<?php

namespace App\Services\Applications;

use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * BR-28: one person may not sign both gates for the same student. A rejection
 * is not a signature, so only approval rows count. Hubin can grant an explicit
 * exception, which is stored as its own history row (no extra column).
 */
final class SignerUniquenessGuard
{
    /**
     * @throws HttpException
     */
    public function assertCanSign(Application $application, User $actor): void
    {
        if ($this->hasException($application, $actor)) {
            return;
        }

        $alreadySigned = ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->whereIn('action', ['kaprog_approved', 'walas_approved'])
            ->where('actor_user_id', $actor->id)
            ->exists();

        if ($alreadySigned) {
            abort(409, 'Satu orang tidak boleh menandatangani dua tahap untuk siswa yang sama.');
        }
    }

    private function hasException(Application $application, User $actor): bool
    {
        return ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->where('action', 'signer_exception_granted')
            ->get(['metadata'])
            ->contains(
                fn (ApplicationHistory $history): bool => (int) ($history->metadata['signer_user_id'] ?? 0) === $actor->id,
            );
    }
}
