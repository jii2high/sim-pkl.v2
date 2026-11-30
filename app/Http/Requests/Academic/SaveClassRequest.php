<?php

namespace App\Http\Requests\Academic;

use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveClassRequest extends FormRequest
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
        $classroom = $this->route('classroom');
        $yearId = (int) $this->input('academic_year_id');
        $majorId = (int) $this->input('major_id');

        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'major_id' => ['required', 'integer', 'exists:majors,id'],
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('classrooms', 'name')
                    ->where(fn ($query) => $query
                        ->where('academic_year_id', $yearId)
                        ->where('major_id', $majorId))
                    ->ignore($classroom instanceof Classroom ? $classroom->id : null),
            ],
            'grade_level' => ['nullable', 'integer', 'min:1', 'max:12'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
