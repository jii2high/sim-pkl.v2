<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

/**
 * One plot call assigns a set of same-company applications, or a single susulan
 * application (BR-11).
 */
class AssignSupervisorRequest extends FormRequest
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
            'company_period_id' => ['required', 'integer', 'exists:company_periods,id'],
            'teacher_user_id' => ['required', 'integer', 'exists:users,id'],
            'application_ids' => ['required_without:susulan_application_id', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'distinct', 'exists:applications,id'],
            'susulan_application_id' => ['required_without:application_ids', 'nullable', 'integer', 'exists:applications,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'application_ids.required_without' => 'Pilih minimal satu pengajuan untuk diplot.',
        ];
    }
}
