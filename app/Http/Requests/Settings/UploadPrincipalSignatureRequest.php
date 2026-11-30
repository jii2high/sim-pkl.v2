<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class UploadPrincipalSignatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('principal_scan.upload') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        // Extension, real MIME, and size are checked again by FileValidator.
        return [
            'signature' => ['required', 'file', 'max:5120'],
        ];
    }
}
