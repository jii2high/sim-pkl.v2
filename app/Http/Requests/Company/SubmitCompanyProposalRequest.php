<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-101: the student's new-company form. Name, address, and the contact person
 * are required because the cover letter and BR-08 need them.
 */
class SubmitCompanyProposalRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:40'],
        ];
    }
}
