<?php

namespace App\Http\Requests\Academic;

use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $year = $this->route('academicYear');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('academic_years', 'code')->ignore($year instanceof AcademicYear ? $year->id : null),
            ],
            'name' => ['required', 'string', 'max:50'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],
            'is_locked' => ['sometimes', 'boolean'],
            'is_current' => ['sometimes', 'boolean'],
        ];
    }
}
