<?php

namespace App\Http\Resources\Company;

use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Signer/examiner identity. A signer has company contacts; an examiner has
 * none, so the same resource serves both tabs (K4).
 *
 * @mixin ExternalPerson
 */
class ExternalPersonResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'organization' => $this->organization,
            'email' => $this->email,
            'phone' => $this->phone,
            'email_verified_at' => $this->email_verified_at?->toDateTimeString(),
            'is_active' => $this->is_active,
            'contacts' => $this->whenLoaded('companyContacts', fn () => $this->companyContacts
                ->map(fn (CompanyContact $contact): array => [
                    'id' => $contact->id,
                    'company_id' => $contact->company_id,
                    'company_name' => $contact->company->name,
                    'contact_role' => $contact->contact_role,
                    'starts_at' => $contact->starts_at->toDateTimeString(),
                    'ended_at' => $contact->ended_at?->toDateTimeString(),
                ])
                ->values()
                ->all(), []),
        ];
    }
}
