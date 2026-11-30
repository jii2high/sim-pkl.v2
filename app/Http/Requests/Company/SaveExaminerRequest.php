<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

/**
 * External examiner identity (BR-75).
 */
class SaveExaminerRequest extends FormRequest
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
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:254'],
            'organization' => ['nullable', 'string', 'max:180'],
            'phone' => ['nullable', 'string', 'max:40'],
        ];
    }
}
