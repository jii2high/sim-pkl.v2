<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Per-company, per-year quota override (BR-02, M2.3-3).
 */
class SetQuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('quota.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
            'quota_override' => ['nullable', 'integer', 'min:1', 'max:999'],
        ];
    }
}
