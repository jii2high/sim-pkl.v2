<?php

namespace App\Http\Resources\Company;

use App\Models\CompanyProposal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A student-proposed company for the student list and the Hubin review tab
 * (BR-101, BR-102).
 *
 * @mixin CompanyProposal
 */
class CompanyProposalResource extends JsonResource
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
            'phone' => $this->phone,
            'email' => $this->email,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'review_note' => $this->review_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'company_id' => $this->company_id,
            'company_period_id' => $this->company_period_id,
            'academic_year' => $this->whenLoaded(
                'academicYear',
                fn (): ?string => $this->academicYear?->name,
            ),
            'student' => $this->whenLoaded('student', fn (): array => [
                'name' => $this->student->user->name,
                'nis' => $this->student->nis,
            ]),
        ];
    }
}
