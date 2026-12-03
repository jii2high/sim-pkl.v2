<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-40, BR-97: the external matrix submit. Business completeness (every item
 * scored) is enforced by SubmitIndustryAssessment; this request only shapes the
 * payload and bounds each value.
 */
class SubmitIndustryAssessmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'scores' => ['required', 'array', 'min:1'],
            'scores.*.item_id' => ['required', 'integer', 'exists:assessment_items,id'],
            'scores.*.score' => ['required', 'numeric', 'between:0,100'],
            'scores.*.time_allocation' => ['nullable', 'numeric', 'min:0'],
            'sick_count' => ['nullable', 'integer', 'min:0'],
            'permit_count' => ['nullable', 'integer', 'min:0'],
            'absent_count' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
