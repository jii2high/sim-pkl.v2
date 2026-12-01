<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The picker always sends the period the search returned, so the server never
 * resolves a company's period from a client-supplied id.
 */
class SubmitApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('application.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_period_id' => ['required', 'integer', 'exists:company_periods,id'],
        ];
    }
}
