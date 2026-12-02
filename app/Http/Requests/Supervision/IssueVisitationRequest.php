<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

class IssueVisitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visitation.issue') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'teacher_user_id' => ['required', 'integer', 'exists:users,id'],
            'company_period_id' => ['required', 'integer', 'exists:company_periods,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Tanggal mulai visitasi tidak boleh di masa lalu.',
        ];
    }
}
