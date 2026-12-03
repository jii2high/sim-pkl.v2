<?php

namespace App\Services\Assessment;

use App\Enums\AssessorType;
use App\Models\AssessmentForm;
use App\Models\GradingScheme;

/**
 * BR-46, D3: the assessment form for one assessor type comes from the published
 * scheme of a major + period. Industry (7.3) and defense (7.4) both resolve
 * their form through the same scope rule.
 */
final class SchemeForms
{
    public function published(int $majorId, int $academicYearId): ?GradingScheme
    {
        return GradingScheme::query()
            ->where('major_id', $majorId)
            ->where('academic_year_id', $academicYearId)
            ->where('status', 'published')
            ->first();
    }

    public function forAssessorType(int $majorId, int $academicYearId, AssessorType $type): ?AssessmentForm
    {
        $scheme = $this->published($majorId, $academicYearId);

        if (! $scheme instanceof GradingScheme) {
            return null;
        }

        return $scheme->components()
            ->with('form')
            ->get()
            ->map(fn ($component) => $component->form)
            ->first(fn ($form) => $form?->assessor_type === $type);
    }
}
