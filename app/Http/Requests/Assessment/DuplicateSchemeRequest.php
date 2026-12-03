<?php

namespace App\Http\Requests\Assessment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-46: a scheme copy targets one major + period and starts as a draft.
 */
class DuplicateSchemeRequest extends FormRequest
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
        ];
    }
}
