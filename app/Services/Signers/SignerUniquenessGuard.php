<?php

namespace App\Services\Signers;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * BR-28: one person may not sign two different steps for the same subject. A
 * rejection is not a signature, so only approvals count. Hubin can grant an
 * explicit exception, which the scope reports.
 */
final class SignerUniquenessGuard
{
    /**
     * @throws HttpException
     */
    public function assertCanSign(
        SignerUniquenessScope $scope,
        int $subjectId,
        int $signerId,
        ?int $step = null,
    ): void {
        if ($scope->exceptionRecorded($subjectId, $signerId, $step)) {
            return;
        }

        if ($scope->alreadySigned($subjectId, $signerId, $step)) {
            abort(409, 'Satu orang tidak boleh menandatangani dua tahap untuk siswa yang sama.');
        }
    }
}
