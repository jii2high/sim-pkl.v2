<?php

namespace Database\Seeders\Dev;

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Str;

/**
 * Local-only data for the M6 external-portal gate: the company's external
 * signers, their company contacts, and one active `report_signing` link.
 * Runs after SigningGateSeeder; DevSeeder refuses production.
 */
class ExternalPortalGateSeeder extends OrderedSeeder
{
    public int $priority = 232;

    public function run(): void
    {
        if (AcademicYear::query()->where('is_current', true)->first() === null) {
            return;
        }

        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Laporan Gate'],
            ['address' => 'Jl. Laporan No. 6, Bekasi', 'is_active' => true],
        );

        $hubin = $this->hubin();
        $pembimbing = $this->person('pembimbing@laporan-gate.test', 'Pembimbing Industri Gate', $company->name);
        $kepala = $this->person('kepala@laporan-gate.test', 'Kepala Industri Gate', $company->name);

        $this->contact($company, $pembimbing, 'pembimbing_industri');
        $this->contact($company, $kepala, 'kepala_industri');

        $active = ExternalAccessLink::query()
            ->where('external_person_id', $pembimbing->id)
            ->where('purpose', ExternalLinkKind::ReportSigning->value)
            ->whereNull('revoked_at')
            ->exists();

        if (! $active) {
            app(IssueLink::class)->handle(
                ExternalLinkKind::ReportSigning,
                $pembimbing,
                $hubin,
                reason: 'seed gate',
            );
        }
    }

    private function hubin(): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'hubin@smkn1kotabekasi.sch.id'],
            ['name' => 'Hubin Gate', 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::Hubin->value)) {
            $user->assignRole(Role::Hubin->value);
        }

        return $user;
    }

    private function person(string $email, string $name, string $organization): ExternalPerson
    {
        return ExternalPerson::query()->updateOrCreate(
            ['email' => $email],
            [
                'full_name' => $name,
                'organization' => $organization,
                'email_normalized' => Str::lower($email),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
    }

    private function contact(Company $company, ExternalPerson $person, string $role): void
    {
        CompanyContact::query()->firstOrCreate(
            [
                'company_id' => $company->id,
                'external_person_id' => $person->id,
                'contact_role' => $role,
                'ended_at' => null,
            ],
            ['starts_at' => now()],
        );
    }
}
