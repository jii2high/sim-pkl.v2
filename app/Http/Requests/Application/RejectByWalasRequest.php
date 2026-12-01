<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-04 at Gate 2: same minimum length, checked server-side so the character
 * counter in the dialog is only a hint.
 */
class RejectByWalasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('gate.approve') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.min' => 'Catatan penolakan minimal 10 karakter.',
        ];
    }
}
