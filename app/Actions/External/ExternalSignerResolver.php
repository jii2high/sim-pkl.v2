<?php

namespace App\Actions\External;

use App\Enums\ApprovalStep;
use App\Models\Application;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;

/**
 * BR-70: the step 3/4 signer is the company's active `pembimbing_industri` /
 * `kepala_industri` contact, resolved to an external person.
 */
final class ExternalSignerResolver
{
    public function forApplication(Application $application, ApprovalStep $step): ?ExternalPerson
    {
        $role = match ($step) {
            ApprovalStep::PembimbingIndustri => 'pembimbing_industri',
            ApprovalStep::KepalaIndustri => 'kepala_industri',
            default => null,
        };

        if ($role === null) {
            return null;
        }

        return CompanyContact::query()
            ->where('company_id', $application->companyPeriod->company_id)
            ->where('contact_role', $role)
            ->whereNull('ended_at')
            ->with('externalPerson')
            ->first()
            ?->externalPerson;
    }
}
