<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The real MIME and size are re-checked by FileStore/FileValidator; `max` here
 * is only the first line of defence (SuratBalasan ≤ 10 MB).
 */
class UploadCompanyReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('company_reply.upload') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas surat balasan perusahaan.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ];
    }
}
