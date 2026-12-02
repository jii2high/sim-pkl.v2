<?php

namespace App\Http\Requests\Supervision;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A reply carries text, a file, or both; one of them must be present or the
 * entry would be marked replied without content.
 */
class GiveFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('guidance.feedback') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'feedback' => ['nullable', 'required_without:file', 'string', 'max:1000'],
            'file' => ['nullable', 'required_without:feedback', 'file', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'feedback.required_without' => 'Isi umpan balik atau unggah berkas.',
            'file.required_without' => 'Isi umpan balik atau unggah berkas.',
        ];
    }
}
