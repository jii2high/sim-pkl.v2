<?php

namespace App\Http\Requests\Application;

use Illuminate\Foundation\Http\FormRequest;

/**
 * BR-04: a rejection needs a note of at least 10 characters. The scope check
 * happens in the controller, where the application is resolved through
 * `VisibleTo` (out of scope answers 404, not 403).
 */
class RejectByKaprogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('application.verify') ?? false;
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
