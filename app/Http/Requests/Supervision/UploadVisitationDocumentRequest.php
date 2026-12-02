<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A visitation photo (jpg/jpeg/png ≤ 5 MB). The real MIME and size are checked
 * by FileStore/FileValidator.
 */
class UploadVisitationDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visitation.document.upload') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'image' => ['required', 'file', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => 'Pilih foto dokumentasi visitasi.',
            'image.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}
