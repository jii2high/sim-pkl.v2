<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-73, AC-68, M6.1-1: the final report and every revision must be a PDF of
 * at most 20 MB. A Word file is rejected here with a "export to PDF" hint; the
 * `%PDF-` byte signature is still enforced by FileValidator (KT-25).
 */
class UploadFinalReportRequest extends FormRequest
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
            'file.required' => 'Pilih berkas laporan final.',
            'file.mimes' => 'Laporan harus berformat PDF. Ekspor dokumen Word ke PDF lebih dahulu.',
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
        ];
    }
}
