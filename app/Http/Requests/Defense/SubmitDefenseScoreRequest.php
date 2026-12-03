<?php

namespace App\Http\Requests\Defense;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-35, AC-07: the examiner's defense scores. Item completeness is enforced by
 * SubmitDefenseScore; this request bounds each value.
 */
class SubmitDefenseScoreRequest extends FormRequest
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
        ];
    }
}
