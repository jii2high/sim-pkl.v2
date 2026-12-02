<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-26: a reject note is mandatory and at least 10 characters.
 */
class RejectStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        return $user->can('report.approve.step1')
            || $user->can('report.approve.step2')
            || $user->can('report.approve.step5');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:10'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Catatan penolakan wajib diisi.',
            'note.min' => 'Catatan penolakan minimal 10 karakter.',
        ];
    }
}
