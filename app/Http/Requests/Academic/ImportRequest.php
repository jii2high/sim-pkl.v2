<?php

namespace App\Http\Requests\Academic;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Import upload. The real extension/MIME/size check happens again in
 * FileValidator; this is the cheap client-facing gate (TRD §11.3).
 */
class ImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('import.run') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:xlsx,csv', 'max:10240'],
        ];
    }
}
