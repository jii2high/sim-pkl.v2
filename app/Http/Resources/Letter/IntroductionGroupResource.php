<?php

namespace App\Http\Resources\Letter;

use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A group waiting for its introduction letter (DESIGN -> Hubin, Persuratan).
 *
 * @mixin IntroductionGroup
 */
class IntroductionGroupResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company' => $this->companyPeriod->company->name,
            'company_address' => $this->companyPeriod->company->address,
            'academic_year' => $this->academicYear->name,
            'closed' => $this->closed_at !== null,
            'members' => $this->members
                ->map(fn (IntroductionGroupMember $member): array => [
                    'id' => $member->application->id,
                    'name' => $member->application->student->user->name,
                    'nis' => $member->application->student->nis,
                    'major' => $member->application->major->name,
                    'classroom' => $member->application->classroom->name,
                ])
                ->values()
                ->all(),
        ];
    }
}
