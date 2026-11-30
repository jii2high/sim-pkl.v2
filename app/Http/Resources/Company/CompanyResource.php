<?php

namespace App\Http\Resources\Company;

use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Company row for the Master Data tab, including the per-year quota and the
 * current signer contacts so the merge dialog can compare relations side by
 * side (BR-54).
 *
 * @mixin Company
 */
class CompanyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'email' => $this->email,
            'website' => $this->website,
            'phone' => $this->phone,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'notes' => $this->notes,
            'is_active' => $this->is_active,
            'merged_into_company_id' => $this->merged_into_company_id,
            'merged_at' => $this->merged_at?->toDateTimeString(),
            'periods_count' => $this->periods_count ?? 0,
            'contacts_count' => $this->contacts_count ?? 0,
            'periods' => $this->whenLoaded('periods', fn () => $this->periods
                ->map(fn (CompanyPeriod $period): array => [
                    'id' => $period->id,
                    'academic_year_id' => $period->academic_year_id,
                    'academic_year' => $period->academicYear->name,
                    'quota_override' => $period->quota_override,
                    'effective_quota' => $period->effectiveQuota(),
                    'is_active' => $period->is_active,
                ])
                ->values()
                ->all(), []),
            'contacts' => $this->whenLoaded('contacts', fn () => $this->contacts
                ->map(fn (CompanyContact $contact): array => [
                    'id' => $contact->id,
                    'contact_role' => $contact->contact_role,
                    'external_person_id' => $contact->external_person_id,
                    'full_name' => $contact->externalPerson->full_name,
                    'email' => $contact->externalPerson->email,
                    'email_verified_at' => $contact->externalPerson->email_verified_at?->toDateTimeString(),
                    'starts_at' => $contact->starts_at->toDateTimeString(),
                    'ended_at' => $contact->ended_at?->toDateTimeString(),
                ])
                ->values()
                ->all(), []),
        ];
    }
}
