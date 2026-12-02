<?php

namespace App\Http\Resources\Supervision;

use App\Models\Application;
use App\Models\SupervisorAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One `sedang_pkl` application waiting for a supervisor (M5.2). The suggested
 * teacher (BR-11, susulan) is the teacher already supervising the same major at
 * the same company.
 *
 * @mixin Application
 */
class PlottingCandidateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $period = $this->companyPeriod;

        $suggested = SupervisorAssignment::query()
            ->whereNull('ended_at')
            ->whereHas('application', fn ($query) => $query
                ->where('company_period_id', $this->company_period_id)
                ->where('major_id', $this->major_id)
                ->where('id', '!=', $this->id))
            ->with('teacherUser')
            ->first()
            ?->teacherUser;

        return [
            'id' => $this->id,
            'company_period_id' => $this->company_period_id,
            'student' => [
                'name' => $this->student->user->name,
                'nis' => $this->student->nis,
            ],
            'classroom' => [
                'id' => $this->classroom->id,
                'name' => $this->classroom->name,
            ],
            'major' => [
                'id' => $this->major->id,
                'name' => $this->major->name,
            ],
            'company' => [
                'id' => $period->company->id,
                'name' => $period->company->name,
                'address' => $period->company->address,
            ],
            'suggested_teacher' => $suggested === null ? null : [
                'id' => $suggested->id,
                'name' => $suggested->name,
            ],
        ];
    }
}
