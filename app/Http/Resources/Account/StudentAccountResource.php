<?php

namespace App\Http\Resources\Account;

use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Student identity plus every enrollment, so the edit form can show the
 * current-year class while the list keeps the history (BR-53, AC-72).
 *
 * @mixin Student
 */
class StudentAccountResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nis' => $this->nis,
            'nisn' => $this->nisn,
            'phone' => $this->phone,
            'address' => $this->address,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'is_active' => $this->user->is_active,
            'has_password' => filled($this->user->password),
            'roles' => $this->user->getRoleNames()->all(),
            'enrollments' => $this->enrollments
                ->map(fn (StudentEnrollment $enrollment): array => [
                    'academic_year_id' => $enrollment->academic_year_id,
                    'academic_year' => $enrollment->academicYear->name,
                    'classroom_id' => $enrollment->classroom_id,
                    'classroom' => $enrollment->classroom->name,
                    'major' => $enrollment->classroom->major->name,
                    'attendance_no' => $enrollment->attendance_no,
                    'status' => $enrollment->status,
                ])
                ->values()
                ->all(),
        ];
    }
}
