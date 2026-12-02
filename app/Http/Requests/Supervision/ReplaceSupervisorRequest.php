<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

class ReplaceSupervisorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('plotting.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'application_id' => ['required', 'integer', 'exists:applications,id'],
            'teacher_user_id' => ['required', 'integer', 'exists:users,id'],
        ];
    }
}
