<?php

namespace App\Http\Requests\Letter;

use Illuminate\Foundation\Http\FormRequest;

class ReissueCompletionLetterRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan penerbitan ulang wajib diisi.',
            'reason.min' => 'Alasan penerbitan ulang minimal 10 karakter.',
            'reason.max' => 'Alasan penerbitan ulang maksimal 500 karakter.',
        ];
    }
}
