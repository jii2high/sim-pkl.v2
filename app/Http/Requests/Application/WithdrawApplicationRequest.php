<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-06 / AC-24: a withdrawal needs a written reason of at least 10 characters.
 */
class WithdrawApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('application.mark_withdrawn') ?? false;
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
            'reason.required' => 'Alasan mundur wajib diisi.',
            'reason.min' => 'Alasan mundur minimal 10 karakter.',
        ];
    }
}
