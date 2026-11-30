<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Merge one duplicate company into another (BR-54, M2.3-1).
 */
class MergeCompanyRequest extends FormRequest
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
        return [
            'source_company_id' => ['required', 'integer', 'exists:companies,id'],
            'target_company_id' => ['required', 'integer', 'exists:companies,id', 'different:source_company_id'],
        ];
    }
}
