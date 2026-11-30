<?php

namespace App\Http\Requests\Academic;

use App\Models\Classroom;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AssignStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('staff.assign') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'assignment_role' => ['required', 'string', Rule::in(['walas', 'kaprog', 'guru'])],
            'major_id' => ['sometimes', 'nullable', 'integer', 'exists:majors,id'],
            'classroom_id' => ['sometimes', 'nullable', 'integer', 'exists:classrooms,id'],
            'starts_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $data = $validator->getData();
            $role = (string) ($data['assignment_role'] ?? '');
            $yearId = (int) ($data['academic_year_id'] ?? 0);
            $majorId = $data['major_id'] ?? null;
            $classroomId = $data['classroom_id'] ?? null;

            if ($role === 'walas') {
                if (blank($classroomId)) {
                    $validator->errors()->add('classroom_id', 'Kelas wajib dipilih untuk Wali Kelas.');
                } elseif (blank($majorId) === false) {
                    $validator->errors()->add('major_id', 'Wali Kelas terikat ke kelas, bukan jurusan.');
                } else {
                    $classroom = Classroom::query()->find((int) $classroomId);

                    if ($classroom !== null && (int) $classroom->academic_year_id !== $yearId) {
                        $validator->errors()->add('classroom_id', 'Kelas bukan milik tahun ajaran yang dipilih.');
                    }
                }

                return;
            }

            if ($role === 'kaprog' || $role === 'guru') {
                if (blank($majorId)) {
                    $validator->errors()->add('major_id', 'Jurusan wajib dipilih untuk Kaprog atau guru.');
                }

                if (blank($classroomId) === false) {
                    $validator->errors()->add('classroom_id', 'Kaprog dan guru terikat ke jurusan, bukan kelas.');
                }
            }
        });
    }
}
