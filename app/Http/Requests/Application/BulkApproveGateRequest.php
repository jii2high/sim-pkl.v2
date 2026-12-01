<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

class BulkApproveGateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gate.approve') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['integer', 'exists:applications,id'],
        ];
    }
}
