<?php

use App\Actions\Academic\AssignStaff;
use App\Actions\Academic\EndStaffAssignment;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function m2AssignHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('M2.1-2: assigning Walas stores the row, grants the role, and audits it', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->for($year)->for($major)->create();
    $teacher = User::factory()->create();

    $assignment = app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $teacher->id,
        'assignment_role' => 'walas',
        'classroom_id' => $classroom->id,
    ]);

    expect($assignment->classroom_id)->toBe($classroom->id)
        ->and($assignment->major_id)->toBeNull()
        ->and($assignment->ended_at)->toBeNull()
        ->and($teacher->fresh()->hasRole(Role::WaliKelas->value))->toBeTrue();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'academic.staff.assign',
        'subject_type' => AcademicStaffAssignment::class,
        'subject_id' => $assignment->id,
    ]);
})->group('M2.1-2');

it('M2.1-2: replacing the Kaprog closes the old assignment and swaps the role', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $first = User::factory()->create();
    $second = User::factory()->create();

    $assignment = app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $first->id,
        'assignment_role' => 'kaprog',
        'major_id' => $major->id,
    ]);

    app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $second->id,
        'assignment_role' => 'kaprog',
        'major_id' => $major->id,
    ]);

    expect($assignment->fresh()->ended_at)->not->toBeNull()
        ->and($first->fresh()->hasRole(Role::Kaprog->value))->toBeFalse()
        ->and($second->fresh()->hasRole(Role::Kaprog->value))->toBeTrue();

    expect(AcademicStaffAssignment::query()
        ->where('academic_year_id', $year->id)
        ->where('assignment_role', 'kaprog')
        ->whereNull('ended_at')
        ->count())->toBe(1);
})->group('M2.1-2');

it('M2.1-2: ending one of two Kaprog assignments keeps the role', function () {
    $year = AcademicYear::factory()->create();
    $firstMajor = Major::factory()->create();
    $secondMajor = Major::factory()->create();
    $teacher = User::factory()->create();

    $first = app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $teacher->id,
        'assignment_role' => 'kaprog',
        'major_id' => $firstMajor->id,
    ]);

    $second = app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $teacher->id,
        'assignment_role' => 'kaprog',
        'major_id' => $secondMajor->id,
    ]);

    app(EndStaffAssignment::class)->handle($first);

    expect($first->fresh()->ended_at)->not->toBeNull()
        ->and($teacher->fresh()->hasRole(Role::Kaprog->value))->toBeTrue();

    app(EndStaffAssignment::class)->handle($second);

    expect($teacher->fresh()->hasRole(Role::Kaprog->value))->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'academic.staff.end',
        'subject_id' => $second->id,
    ]);
})->group('M2.1-2');

it('M2.1-2: ending a Walas keeps another role the teacher still holds', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->for($year)->for($major)->create();
    $teacher = User::factory()->create();

    $walas = app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $teacher->id,
        'assignment_role' => 'walas',
        'classroom_id' => $classroom->id,
    ]);

    app(AssignStaff::class)->handle([
        'academic_year_id' => $year->id,
        'user_id' => $teacher->id,
        'assignment_role' => 'guru',
        'major_id' => $major->id,
    ]);

    app(EndStaffAssignment::class)->handle($walas);

    expect($teacher->fresh()->hasRole(Role::WaliKelas->value))->toBeFalse()
        ->and($teacher->fresh()->hasRole(Role::GuruPembimbing->value))->toBeTrue();
})->group('M2.1-2');

it('M2.1-2: a Hubin assigns staff over HTTP and the role follows', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $teacher = User::factory()->create();

    $this->actingAs(m2AssignHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.assignments.store'), [
            'academic_year_id' => $year->id,
            'user_id' => $teacher->id,
            'assignment_role' => 'guru',
            'major_id' => $major->id,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($teacher->fresh()->hasRole(Role::GuruPembimbing->value))->toBeTrue();
})->group('M2.1-2');

it('M2.1-2: rejects a Walas without a class and a guru with a class', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->for($year)->for($major)->create();
    $teacher = User::factory()->create();

    $this->actingAs(m2AssignHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.assignments.store'), [
            'academic_year_id' => $year->id,
            'user_id' => $teacher->id,
            'assignment_role' => 'walas',
        ])
        ->assertSessionHasErrors('classroom_id');

    $this->actingAs(m2AssignHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.assignments.store'), [
            'academic_year_id' => $year->id,
            'user_id' => $teacher->id,
            'assignment_role' => 'guru',
            'major_id' => $major->id,
            'classroom_id' => $classroom->id,
        ])
        ->assertSessionHasErrors('classroom_id');

    expect(AcademicStaffAssignment::query()->count())->toBe(0);
})->group('M2.1-2');

it('M2.1-2: a non-Hubin cannot assign staff', function () {
    $year = AcademicYear::factory()->create();
    $major = Major::factory()->create();
    $teacher = User::factory()->create();
    $student = User::factory()->create();
    $student->assignRole(Role::Siswa->value);

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('master-data.assignments.store'), [
            'academic_year_id' => $year->id,
            'user_id' => $teacher->id,
            'assignment_role' => 'guru',
            'major_id' => $major->id,
        ])
        ->assertForbidden();
})->group('M2.1-2');
