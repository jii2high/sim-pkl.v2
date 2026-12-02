<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-72, AC-54: bulk signing carries the report ids the actor confirmed and the
 * password; the server re-validates each report in its own transaction.
 */
class BulkApproveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'report_ids' => ['required', 'array', 'min:1', 'max:200'],
            'report_ids.*' => ['integer'],
            'current_password' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_ids.required' => 'Pilih minimal satu laporan.',
            'report_ids.max' => 'Tanda tangan massal maksimal 200 laporan sekaligus.',
            'current_password.required' => 'Masukkan kata sandi untuk menandatangani.',
        ];
    }
}
