<?php

namespace App\Actions\Company;

use App\Models\Company;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates or updates a company (BR-54). Email, website, and phone are unique
 * on their normalized form — a duplicate is a 422 here, before the database
 * unique key would trip. Similar names/addresses are only a warning, handled by
 * CompanyDuplicates at the controller.
 */
final class SaveCompany
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     name: string, address?: string|null, email?: string|null,
     *     website?: string|null, phone?: string|null, contact_name?: string|null,
     *     contact_phone?: string|null, notes?: string|null, is_active?: bool
     * }  $data
     */
    public function handle(array $data, ?Company $company = null): Company
    {
        $email = Company::normalizeEmail($data['email'] ?? null);
        $website = Company::normalizeWebsite($data['website'] ?? null);
        $phone = Company::normalizePhone($data['phone'] ?? null);

        $errors = [];

        foreach ([
            ['email_normalized', 'email', 'Email perusahaan sudah dipakai perusahaan lain.', $email],
            ['website_normalized', 'website', 'Website sudah dipakai perusahaan lain.', $website],
            ['phone_normalized', 'phone', 'Telepon sudah dipakai perusahaan lain.', $phone],
        ] as [$column, $errorKey, $message, $value]) {
            if ($this->isTaken($column, $value, $company)) {
                $errors[$errorKey] = $message;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($data, $company): Company {
            $old = $company?->only(['name', 'address', 'email', 'website', 'phone', 'is_active']);

            $company ??= new Company;

            $company->fill([
                'name' => trim($data['name']),
                'address' => $this->nullable($data['address'] ?? null),
                'email' => $data['email'] ?? null,
                'website' => $this->nullable($data['website'] ?? null),
                'phone' => $this->nullable($data['phone'] ?? null),
                'contact_name' => $this->nullable($data['contact_name'] ?? null),
                'contact_phone' => $this->nullable($data['contact_phone'] ?? null),
                'notes' => $this->nullable($data['notes'] ?? null),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();

            $this->audit->log(
                action: $old === null ? 'company.create' : 'company.update',
                subjectType: Company::class,
                subjectId: $company->id,
                old: $old,
                new: $company->only(['name', 'address', 'email', 'website', 'phone', 'is_active']),
            );

            return $company;
        });
    }

    private function isTaken(string $column, ?string $value, ?Company $company): bool
    {
        if ($value === null) {
            return false;
        }

        $query = Company::query()->where($column, $value);

        if ($company instanceof Company && $company->exists) {
            $query->whereKeyNot($company->id);
        }

        return $query->exists();
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
