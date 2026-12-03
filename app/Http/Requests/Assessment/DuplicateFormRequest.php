<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-44: a copy targets one major + period. The title is optional and defaults
 * to "<asal> (salinan)".
 */
class DuplicateFormRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:180'],
        ];
    }
}
