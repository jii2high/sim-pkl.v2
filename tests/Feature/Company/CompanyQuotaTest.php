<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function quotaHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('M2.3-3: a period without an override falls back to the school default', function () {
    $period = CompanyPeriod::factory()->create(['quota_override' => null]);

    expect($period->effectiveQuota())
        ->toBe(app(SettingsRepository::class)->int('quota_default'));
})->group('M2.3-3');

it('M2.3-3: Hubin sets a per-company quota override for the year', function () {
    $company = Company::factory()->create();
    $year = AcademicYear::factory()->create();

    $this->actingAs(quotaHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.quota.set'), [
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'quota_override' => 4,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $period = CompanyPeriod::query()
        ->where('company_id', $company->id)
        ->where('academic_year_id', $year->id)
        ->first();

    expect($period)->not->toBeNull()
        ->and($period->quota_override)->toBe(4)
        ->and($period->effectiveQuota())->toBe(4);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'company.quota.set',
        'subject_type' => CompanyPeriod::class,
    ]);
})->group('M2.3-3');

it('M2.3-3: sending a null override clears the period back to the default', function () {
    $company = Company::factory()->create();
    $year = AcademicYear::factory()->create();
    CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $year->id,
        'quota_override' => 9,
    ]);

    $this->actingAs(quotaHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.quota.set'), [
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'quota_override' => null,
        ])
        ->assertSessionHasNoErrors();

    $period = CompanyPeriod::query()
        ->where('company_id', $company->id)
        ->where('academic_year_id', $year->id)
        ->first();

    expect($period->quota_override)->toBeNull();
})->group('M2.3-3');

it('M2.3-3: a quota below one is rejected', function () {
    $company = Company::factory()->create();
    $year = AcademicYear::factory()->create();

    $this->actingAs(quotaHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.quota.set'), [
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'quota_override' => 0,
        ])
        ->assertSessionHasErrors('quota_override');

    expect(CompanyPeriod::query()->count())->toBe(0);
})->group('M2.3-3');

it('M2.3-3: a non-Hubin cannot set a quota', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);
    $company = Company::factory()->create();
    $year = AcademicYear::factory()->create();

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('master-data.quota.set'), [
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
            'quota_override' => 3,
        ])
        ->assertForbidden();
})->group('M2.3-3');
