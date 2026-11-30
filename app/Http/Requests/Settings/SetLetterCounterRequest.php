<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class SetLetterCounterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'next_number' => ['required', 'integer', 'min:1', 'max:9999999999'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
