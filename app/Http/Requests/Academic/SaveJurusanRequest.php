<?php

namespace App\Http\Requests\Academic;

use App\Models\Major;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveJurusanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') === true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $major = $this->route('major');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('majors', 'code')->ignore($major instanceof Major ? $major->id : null),
            ],
            'name' => ['required', 'string', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
