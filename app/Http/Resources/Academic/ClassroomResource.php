<?php

namespace App\Http\Resources\Academic;

use App\Models\Classroom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Classroom
 */
class ClassroomResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'grade_level' => $this->grade_level,
            'is_active' => $this->is_active,
            'academic_year_id' => $this->academic_year_id,
            'major_id' => $this->major_id,
            'major' => [
                'id' => $this->major->id,
                'code' => $this->major->code,
                'name' => $this->major->name,
            ],
            'academic_year' => [
                'id' => $this->academicYear->id,
                'name' => $this->academicYear->name,
            ],
        ];
    }
}
