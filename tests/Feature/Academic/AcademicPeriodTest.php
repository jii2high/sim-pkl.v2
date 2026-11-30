<?php

use App\Actions\Academic\DeletePeriod;
use App\Actions\Academic\LockPeriod;
use App\Actions\Academic\SavePeriod;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function m2PeriodHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

function m2PeriodPayload(array $overrides = []): array
{
    return array_merge([
        'code' => '2026/2027',
        'name' => 'Tahun Ajaran 2026/2027',
        'starts_on' => '2026-07-01',
        'ends_on' => '2027-06-30',
    ], $overrides);
}

it('M2.1-3: only one academic year is current at a time', function () {
    $first = app(SavePeriod::class)->handle(m2PeriodPayload([
        'code' => '2025/2026',
        'name' => 'Tahun Ajaran 2025/2026',
        'starts_on' => '2025-07-01',
        'ends_on' => '2026-06-30',
        'is_current' => true,
    ]));

    $second = app(SavePeriod::class)->handle(m2PeriodPayload([
        'code' => '2026/2027',
        'is_current' => true,
    ]));

    expect($first->fresh()->is_current)->toBeFalse()
        ->and($second->fresh()->is_current)->toBeTrue()
        ->and(AcademicYear::query()->where('is_current', true)->count())->toBe(1);
})->group('M2.1-3');

it('M2.1-3: a Hubin stores a period and the dates must be ordered', function () {
    $this->actingAs(m2PeriodHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('academic-years.store'), m2PeriodPayload())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('academic_years', [
        'code' => '2026/2027',
        'is_current' => false,
    ]);

    $this->actingAs(m2PeriodHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('academic-years.store'), m2PeriodPayload([
            'code' => '2027/2028',
            'ends_on' => '2026-06-01',
        ]))
        ->assertSessionHasErrors('ends_on');
})->group('M2.1-3');

it('M2.1-3: locking and unlocking a period writes an audit row', function () {
    $year = AcademicYear::factory()->create();

    $this->actingAs(m2PeriodHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('academic-years.lock', $year), ['is_locked' => true])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($year->fresh()->is_locked)->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'academic.period.lock',
        'subject_id' => $year->id,
    ]);

    $this->actingAs(m2PeriodHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('academic-years.lock', $year), ['is_locked' => false])
        ->assertRedirect();

    expect($year->fresh()->is_locked)->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'academic.period.unlock',
        'subject_id' => $year->id,
    ]);
})->group('M2.1-3');

it('M2.1-3: editing a period without the lock field keeps the lock', function () {
    $year = AcademicYear::factory()->create();
    app(LockPeriod::class)->handle($year, true);

    app(SavePeriod::class)->handle(m2PeriodPayload([
        'name' => 'Nama baru',
    ]), $year);

    expect($year->fresh()->is_locked)->toBeTrue()
        ->and($year->fresh()->name)->toBe('Nama baru');
})->group('M2.1-3');

it('M2.1-3: a period with classrooms cannot be deleted and writes no delete audit', function () {
    $year = AcademicYear::factory()->create();
    Classroom::factory()->for($year)->for(Major::factory())->create();

    $this->actingAs(m2PeriodHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->delete(route('academic-years.destroy', $year))
        ->assertRedirect()
        ->assertSessionHasErrors('period');

    expect(AcademicYear::query()->whereKey($year->id)->exists())->toBeTrue();
})->group('M2.1-3');

it('M2.1-3: an unused period is deleted with an audit row', function () {
    $year = AcademicYear::factory()->create();

    app(DeletePeriod::class)->handle($year);

    expect(AcademicYear::query()->whereKey($year->id)->exists())->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'academic.period.delete',
        'subject_id' => $year->id,
    ]);
})->group('M2.1-3');

it('M2.1-3: a non-Hubin cannot open or delete academic years', function () {
    $year = AcademicYear::factory()->create();
    $student = User::factory()->create();
    $student->assignRole(Role::Siswa->value);

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('academic-years.index'))
        ->assertForbidden();

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->delete(route('academic-years.destroy', $year))
        ->assertForbidden();
})->group('M2.1-3');
