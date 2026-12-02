<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-26, M6.1-1: a revision after a reject is a PDF of at most 20 MB; a Word
 * file is rejected with the same "export to PDF" hint as the first upload.
 */
class UploadRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('report.upload') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:pdf', 'max:20480'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Pilih berkas revisi laporan.',
            'file.mimes' => 'Laporan harus berformat PDF. Ekspor dokumen Word ke PDF lebih dahulu.',
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
        ];
    }
}
