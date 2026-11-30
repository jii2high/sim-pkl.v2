<?php

namespace App\Http\Requests\Account;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Create/update a staff account (K3: one form, roles selected explicitly).
 */
class SaveStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('master.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $staff = $this->route('staff');
        $userId = $staff instanceof User ? $staff->id : null;

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:254',
                $this->schoolDomain(...),
                Rule::unique('users', 'email_normalized')->ignore($userId),
            ],
            'nip' => ['nullable', 'string', 'max:30', Rule::unique('staff_profiles', 'nip')->ignore($userId, 'user_id')],
            'rank_title' => ['nullable', 'string', 'max:80'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::in([
                Role::Hubin->value,
                Role::KepalaSekolah->value,
                Role::GuruPembimbing->value,
            ])],
        ];
    }

    private function schoolDomain(string $attribute, mixed $value, Closure $fail): void
    {
        if (
            ! is_string($value)
            || ! Str::endsWith(Str::lower(trim($value)), '@'.User::SCHOOL_EMAIL_DOMAIN)
        ) {
            $fail('Email harus memakai domain @'.User::SCHOOL_EMAIL_DOMAIN.'.');
        }
    }
}
