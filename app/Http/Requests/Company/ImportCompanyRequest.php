<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Company sheet upload (M2.3). The file validator rechecks extension, MIME, and
 * size server-side (TRD §11.3).
 */
class ImportCompanyRequest extends FormRequest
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
