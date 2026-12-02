<?php

namespace App\Http\Requests\Letter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * One request for single and series issuance. The single endpoint takes exactly
 * one group; the series endpoint takes up to 26 (letters a-z). `number` and
 * `suffix` are the Hubin overrides from the issue dialog (BR-15).
 */
class IssueIntroductionLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'group_ids' => [
                'required',
                'array',
                'min:1',
                'max:26',
                Rule::when($this->routeIs('persuratan.introduction.store'), ['size:1']),
            ],
            'group_ids.*' => ['integer', 'distinct', 'exists:introduction_groups,id'],
            'number' => ['nullable', 'integer', 'min:1', 'max:9999999999'],
            'suffix' => ['nullable', 'string', 'regex:/^[a-z0-9]{1,3}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'group_ids.required' => 'Pilih minimal satu kelompok surat.',
            'group_ids.size' => 'Penerbitan tunggal hanya untuk satu kelompok.',
            'group_ids.max' => 'Rangkaian maksimal 26 kelompok.',
            'group_ids.*.distinct' => 'Kelompok yang dipilih tidak boleh berulang.',
            'group_ids.*.exists' => 'Kelompok surat tidak ditemukan.',
            'number.min' => 'Nomor surat minimal 1.',
            'suffix.regex' => 'Sisipan harus 1-3 karakter huruf kecil atau angka.',
        ];
    }
}
