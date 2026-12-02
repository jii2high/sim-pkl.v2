<?php

namespace App\Services\Signers;

/**
 * BR-28: the facts a signer-uniqueness guard needs — whether the same person
 * already signed another step for the subject, and whether Hubin recorded an
 * explicit exception. Applications answer this from `application_histories`
 * and reports from `report_approvals`, so the guard takes this seam.
 */
interface SignerUniquenessScope
{
    public function alreadySigned(int $subjectId, int $signerId, ?int $step): bool;

    public function exceptionRecorded(int $subjectId, int $signerId, ?int $step): bool;
}
