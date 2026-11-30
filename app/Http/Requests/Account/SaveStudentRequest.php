<?php

namespace App\Http\Requests\Account;

use App\Models\Student;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create/update a student account. Used by both routes; `{student}` is present
 * on update and is what the unique rules ignore.
 */
class SaveStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $student = $this->route('student');
        $studentId = $student instanceof Student ? $student->id : null;
        $userId = $student instanceof Student ? $student->user_id : null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:254',
                $this->schoolDomain(...),
                Rule::unique('users', 'email_normalized')->ignore($userId),
            ],
            'nis' => ['required', 'string', 'max:30', Rule::unique('students', 'nis')->ignore($studentId)],
            'nisn' => ['nullable', 'string', 'max:20', Rule::unique('students', 'nisn')->ignore($studentId)],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'attendance_no' => ['nullable', 'integer', 'min:1', 'max:999'],
        ];
    }

    private function schoolDomain(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            ! is_string($value)
            || ! Str::endsWith(Str::lower(trim($value)), '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            $fail('Email harus memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.');
        }
    }
}
