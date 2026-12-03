<?php

namespace App\Http\Resources\Assessment;

use App\Models\GradingScheme;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin GradingScheme
 */
class GradingSchemeResource extends JsonResource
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
            'academic_year_name' => $this->whenLoaded('academicYear', fn (): string => $this->academicYear->name),
            'status' => $this->status,
            'passing_score' => $this->passing_score,
            'duplicated_from_scheme_id' => $this->duplicated_from_scheme_id,
            'published_at' => $this->published_at?->toIso8601String(),
            'locked_at' => $this->locked_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'final_grades_count' => $this->whenCounted('finalGrades'),
            'components' => $this->components
                ->sortBy('sort_order')
                ->values()
                ->map(fn ($component): array => [
                    'id' => $component->id,
                    'form_id' => $component->form_id,
                    'form_title' => $component->form?->title,
                    'assessor_type' => $component->form?->assessor_type->value,
                    'label' => $component->label,
                    'weight' => $component->weight,
                    'sort_order' => $component->sort_order,
                ]),
        ];
    }
}
