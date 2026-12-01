<?php

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Major;
use App\Models\Student;
use App\Models\User;
use App\Services\Scope\VisibleTo;

it('scopes classrooms by Walas assignment', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $classroom = Classroom::factory()->create(['academic_year_id' => $year->id]);

    $user = User::factory()->create();
    AcademicStaffAssignment::factory()->create([
        'user_id' => $user->id,
        'academic_year_id' => $year->id,
        'classroom_id' => $classroom->id,
        'major_id' => null,
        'assignment_role' => 'walas',
    ]);

    expect((new VisibleTo($user, Role::WaliKelas))->classroomIds())->toBe([$classroom->id])
        ->and((new VisibleTo($user, Role::Kaprog))->classroomIds())->toBe([]);
});

it('scopes majors by Kaprog and teacher assignment', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();

    $user = User::factory()->create();
    AcademicStaffAssignment::factory()->create([
        'user_id' => $user->id,
        'academic_year_id' => $year->id,
        'classroom_id' => null,
        'major_id' => $major->id,
        'assignment_role' => 'kaprog',
    ]);

    expect((new VisibleTo($user, Role::Kaprog))->majorIds())->toBe([$major->id])
        ->and((new VisibleTo($user, Role::GuruPembimbing))->majorIds())->toBe([$major->id])
        ->and((new VisibleTo($user, Role::Siswa))->majorIds())->toBe([]);
});

it('scopes a student to its own record', function () {
    $user = User::factory()->create();
    $student = Student::factory()->create(['user_id' => $user->id]);

    expect((new VisibleTo($user, Role::Siswa))->studentId())->toBe($student->id)
        ->and((new VisibleTo($user, Role::Kaprog))->studentId())->toBeNull();
});
