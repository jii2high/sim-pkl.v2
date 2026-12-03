<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-44: form metadata plus the full Bagian -> Butir structure. Replacing the
 * structure is always a whole-form write, so the editor never patches rows.
 */
class SaveFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('form.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'title' => ['required', 'string', 'max:180'],
            'assessor_type' => ['required', 'string', 'in:industry,defense'],
            'uses_time_allocation' => ['boolean'],
            'has_attendance' => ['boolean'],
            'has_notes' => ['boolean'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.description' => ['nullable', 'string', 'max:2000'],
            'sections.*.items' => ['array'],
            'sections.*.items.*.label' => ['required', 'string', 'max:255'],
            'sections.*.items.*.description' => ['nullable', 'string', 'max:4000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sections.required' => 'Formulir wajib memiliki minimal satu bagian.',
            'sections.min' => 'Formulir wajib memiliki minimal satu bagian.',
        ];
    }
}
