<?php

namespace App\Actions\Company;

use App\Models\ExternalPerson;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Marks a signer's email as verified (K5). In M2 Hubin does this by hand; M6.3
 * replaces it with the automatic email verification.
 */
final class VerifySigner
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(ExternalPerson $person): ExternalPerson
    {
        return DB::transaction(function () use ($person): ExternalPerson {
            $old = ['email_verified_at' => $person->email_verified_at?->toDateTimeString()];

            $person->forceFill(['email_verified_at' => now()])->save();

            $this->audit->log(
                action: 'company.signer.verify',
                subjectType: ExternalPerson::class,
                subjectId: $person->id,
                old: $old,
                new: ['email_verified_at' => $person->email_verified_at?->toDateTimeString()],
            );

            return $person;
        });
    }
}
