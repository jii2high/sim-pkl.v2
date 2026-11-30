<?php

namespace App\Http\Resources\Academic;

use App\Models\AcademicStaffAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AcademicStaffAssignment
 */
class StaffAssignmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'assignment_role' => $this->assignment_role,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ended_at' => $this->ended_at?->toIso8601String(),
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
                'email' => $this->user->email,
            ],
            'major' => $this->major === null ? null : [
                'id' => $this->major->id,
                'code' => $this->major->code,
                'name' => $this->major->name,
            ],
            'classroom' => $this->classroom === null ? null : [
                'id' => $this->classroom->id,
                'name' => $this->classroom->name,
            ],
            'academic_year' => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
            ],
        ];
    }
}
