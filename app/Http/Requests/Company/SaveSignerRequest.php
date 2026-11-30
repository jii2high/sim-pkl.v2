<?php

namespace App\Http\Requests\Company;

use App\Actions\Company\SaveSigner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Signer identity and role (BR-07). Only the two individual roles are accepted;
 * a free-text generic department never reaches the action.
 */
class SaveSignerRequest extends FormRequest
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
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:180'],
            'contact_role' => ['required', 'string', Rule::in(SaveSigner::ROLES)],
        ];
    }
}
