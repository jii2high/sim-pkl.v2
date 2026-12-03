<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-46: scheme metadata plus its one or two components. Weight totals and
 * form scope are checked by SchemeValidator so the error stays business-level.
 */
class SaveSchemeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('scheme.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'passing_score' => ['nullable', 'numeric', 'between:0,100'],
            'components' => ['required', 'array', 'min:1', 'max:2'],
            'components.*.form_id' => ['required', 'integer', 'exists:assessment_forms,id'],
            'components.*.label' => ['required', 'string', 'max:120'],
            'components.*.weight' => ['required', 'numeric', 'gt:0', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'components.required' => 'Skema wajib memiliki satu atau dua komponen.',
            'components.min' => 'Skema wajib memiliki satu atau dua komponen.',
            'components.max' => 'Skema hanya boleh memiliki dua komponen.',
        ];
    }
}
