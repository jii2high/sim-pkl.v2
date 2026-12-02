<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Bimbingan is pdf/doc/docx ≤ 10 MB; the real MIME and size are checked by
 * FileStore/FileValidator.
 */
class UploadGuidanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('guidance.upload') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas bimbingan.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
