<?php

use App\Enums\Role;
use App\Models\Company;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function companyHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('AC-13: rejects a company whose email differs only in letter case', function () {
    Company::factory()->create(['email' => 'sales@contoh-jaya.co.id']);

    $this->actingAs(companyHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.companies.store'), [
            'name' => 'PT Contoh Jaya Abadi',
            'email' => 'Sales@Contoh-Jaya.co.id',
        ])
        ->assertSessionHasErrors('email');

    expect(Company::query()->count())->toBe(1);
})->group('AC-13');

it('AC-13: rejects duplicate website and phone on the normalized value', function () {
    Company::factory()->create([
        'email' => 'satu@contoh-jaya.co.id',
        'website' => 'https://www.contoh-jaya.co.id/',
        'phone' => '0812-3456-7890',
    ]);

    $this->actingAs(companyHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.companies.store'), [
            'name' => 'PT Contoh Jaya',
            'website' => 'contoh-jaya.co.id',
            'phone' => '081234567890',
        ])
        ->assertSessionHasErrors(['website', 'phone']);

    expect(Company::query()->count())->toBe(1);
})->group('AC-13');

it('AC-13: a similar name only warns and still saves the company', function () {
    Company::factory()->create(['name' => 'PT Contoh Jaya']);

    $this->actingAs(companyHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.companies.store'), [
            'name' => 'PT Contoh Jaya',
            'email' => 'kedua@contoh-jaya.co.id',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(Company::query()->count())->toBe(2);
    $this->assertDatabaseHas('audit_logs', ['action' => 'company.create']);
})->group('AC-13');

it('AC-13: an update does not collide with itself', function () {
    $company = Company::factory()->create(['email' => 'satu@contoh-jaya.co.id']);

    $this->actingAs(companyHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->put(route('master-data.companies.update', $company), [
            'name' => $company->name,
            'email' => 'Satu@Contoh-Jaya.co.id',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($company->fresh()->email)->toBe('satu@contoh-jaya.co.id');
})->group('AC-13');

it('AC-13: a non-Hubin cannot save a company', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('master-data.companies.store'), ['name' => 'PT Baru'])
        ->assertForbidden();
})->group('AC-13');
