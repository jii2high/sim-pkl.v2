<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function signerHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('M2.3-2: stores a signer as an external person with an active company role', function () {
    $company = Company::factory()->create();

    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.signers.store'), [
            'company_id' => $company->id,
            'full_name' => 'Budi Santoso',
            'email' => 'Budi.Santoso@contoh.co.id',
            'contact_role' => 'pembimbing_industri',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $person = ExternalPerson::query()->where('email', 'budi.santoso@contoh.co.id')->first();

    expect($person)->not->toBeNull()
        ->and($person->email_verified_at)->toBeNull()
        ->and(CompanyContact::query()
            ->where('company_id', $company->id)
            ->where('external_person_id', $person->id)
            ->where('contact_role', 'pembimbing_industri')
            ->whereNull('ended_at')
            ->exists())->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'company.signer.save',
        'subject_type' => ExternalPerson::class,
    ]);
})->group('M2.3-2');

it('M2.3-2: rejects a generic title such as HRD as the signer role', function () {
    $company = Company::factory()->create();

    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.signers.store'), [
            'company_id' => $company->id,
            'full_name' => 'Bagian HRD',
            'email' => 'hrd@contoh.co.id',
            'contact_role' => 'HRD',
        ])
        ->assertSessionHasErrors('contact_role');

    expect(ExternalPerson::query()->count())->toBe(0);
})->group('M2.3-2');

it('M2.3-2: requires a real email for a signer', function () {
    $company = Company::factory()->create();

    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.signers.store'), [
            'company_id' => $company->id,
            'full_name' => 'Budi Santoso',
            'email' => '',
            'contact_role' => 'kepala_industri',
        ])
        ->assertSessionHasErrors('email');

    expect(ExternalPerson::query()->count())->toBe(0);
})->group('M2.3-2');

it('M2.3-2: verifying a signer stamps the email and writes an audit row', function () {
    $person = ExternalPerson::factory()->create();

    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('master-data.signers.verify', $person))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($person->fresh()->email_verified_at)->not->toBeNull();
    $this->assertDatabaseHas('audit_logs', [
        'action' => 'company.signer.verify',
        'subject_type' => ExternalPerson::class,
        'subject_id' => $person->id,
    ]);
})->group('M2.3-2');

it('M2.3-2: saving the same role again ends the previous contact', function () {
    $company = Company::factory()->create();
    $first = ExternalPerson::factory()->create();
    $previous = CompanyContact::factory()->create([
        'company_id' => $company->id,
        'external_person_id' => $first->id,
        'contact_role' => 'kepala_industri',
    ]);

    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.signers.store'), [
            'company_id' => $company->id,
            'full_name' => 'Siti Aminah',
            'email' => 'siti@contoh.co.id',
            'contact_role' => 'kepala_industri',
        ])
        ->assertSessionHasNoErrors();

    expect($previous->fresh()->ended_at)->not->toBeNull()
        ->and(CompanyContact::query()
            ->where('company_id', $company->id)
            ->where('contact_role', 'kepala_industri')
            ->whereNull('ended_at')
            ->count())->toBe(1);
})->group('M2.3-2');

it('M2.3-2: an examiner is saved without a company contact', function () {
    $this->actingAs(signerHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.examiners.store'), [
            'full_name' => 'Dewi Lestari',
            'email' => 'dewi@contoh.co.id',
            'organization' => 'PT Penilai',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $person = ExternalPerson::query()->where('email', 'dewi@contoh.co.id')->first();

    expect($person)->not->toBeNull()
        ->and($person->companyContacts()->count())->toBe(0);
})->group('M2.3-2');

it('M2.3-2: a non-Hubin cannot save a signer', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);
    $company = Company::factory()->create();

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('master-data.signers.store'), [
            'company_id' => $company->id,
            'full_name' => 'Budi Santoso',
            'email' => 'budi@contoh.co.id',
            'contact_role' => 'pembimbing_industri',
        ])
        ->assertForbidden();
})->group('M2.3-2');
