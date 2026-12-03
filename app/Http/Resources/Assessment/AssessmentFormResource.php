<?php

namespace App\Http\Resources\Assessment;

use App\Models\AssessmentForm;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AssessmentForm
 */
class AssessmentFormResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'major_id' => $this->major_id,
            'major_name' => $this->whenLoaded('major', fn (): string => $this->major->name),
            'academic_year_id' => $this->academic_year_id,
            'academic_year_name' => $this->whenLoaded('academicYear', fn (): ?string => $this->academicYear?->name),
            'is_template' => $this->is_template,
            'title' => $this->title,
            'assessor_type' => $this->assessor_type->value,
            'uses_time_allocation' => $this->uses_time_allocation,
            'has_attendance' => $this->has_attendance,
            'has_notes' => $this->has_notes,
            'duplicated_from_form_id' => $this->duplicated_from_form_id,
            'locked_at' => $this->locked_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'submissions_count' => $this->whenCounted('submissions'),
            'sections' => AssessmentSectionResource::collection(
                $this->sections->sortBy('sort_order')->values(),
            ),
        ];
    }
}
