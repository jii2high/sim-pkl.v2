<?php

namespace App\Actions\Company;

use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Saves an industry signer as an `external_people` row plus a `company_contacts`
 * role (K4, BR-07). Only the two individual roles are accepted — a generic
 * department such as "HRD" is rejected. The person starts unverified; VerifySigner
 * flips `email_verified_at`.
 */
final class SaveSigner
{
    public const ROLES = ['pembimbing_industri', 'kepala_industri'];

    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{
     *     company_id: int, full_name: string, email: string,
     *     phone?: string|null, organization?: string|null, contact_role: string
     * }  $data
     */
    public function handle(array $data): ExternalPerson
    {
        $role = (string) $data['contact_role'];

        if (! in_array($role, self::ROLES, true)) {
            throw ValidationException::withMessages([
                'contact_role' => 'Jabatan signer harus Pembimbing Industri atau Kepala Industri, bukan jabatan generik.',
            ]);
        }

        $email = Str::lower(trim((string) $data['email']));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw ValidationException::withMessages([
                'email' => 'Email signer wajib diisi dan valid.',
            ]);
        }

        $company = Company::query()->whereKey($data['company_id'])->whereNull('merged_at')->first();

        if ($company === null) {
            throw ValidationException::withMessages([
                'company_id' => 'Perusahaan tidak ditemukan.',
            ]);
        }

        return DB::transaction(function () use ($data, $role, $email, $company): ExternalPerson {
            $person = ExternalPerson::query()->where('email_normalized', $email)->first();

            if ($person === null) {
                $person = new ExternalPerson;
            }

            $old = $person->only(['full_name', 'email', 'organization']);

            $person->fill([
                'full_name' => trim((string) $data['full_name']),
                'organization' => $data['organization'] ?? $company->name,
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'is_active' => true,
            ])->save();

            $this->attach($company, $person, $role);

            $this->audit->log(
                action: 'company.signer.save',
                subjectType: ExternalPerson::class,
                subjectId: $person->id,
                old: $old,
                new: [
                    'company_id' => $company->id,
                    'contact_role' => $role,
                    'email' => $person->email,
                ],
            );

            return $person;
        });
    }

    private function attach(Company $company, ExternalPerson $person, string $role): void
    {
        $current = CompanyContact::query()
            ->where('company_id', $company->id)
            ->where('contact_role', $role)
            ->whereNull('ended_at')
            ->first();

        if ($current !== null && $current->external_person_id === $person->id) {
            return;
        }

        if ($current !== null) {
            $current->forceFill(['ended_at' => now()])->save();
        }

        CompanyContact::create([
            'company_id' => $company->id,
            'external_person_id' => $person->id,
            'contact_role' => $role,
            'starts_at' => now(),
        ]);
    }
}
