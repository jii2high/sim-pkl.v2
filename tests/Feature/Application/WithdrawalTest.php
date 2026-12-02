<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\FinalGrade;
use App\Models\GuidanceEntry;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m51WithdrawWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory(),
        'academic_year_id' => $year->id,
    ]);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);

    $studentUser = User::factory()->create();
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);

    return compact('year', 'major', 'classroom', 'period', 'kaprog', 'studentUser', 'student', 'enrollment');
}

/**
 * @param  array<string, mixed>  $world
 */
function m51WithdrawApplication(array $world): Application
{
    return Application::factory()->create([
        'student_enrollment_id' => $world['enrollment']->id,
        'company_period_id' => $world['period']->id,
        'status' => ApplicationStatus::SedangPkl->value,
        'start_date' => '2026-07-01',
        'end_date' => '2026-12-31',
    ]);
}

it('AC-23: penandaan mundur ditolak saat nilai akhir sudah dirilis', function () {
    $world = m51WithdrawWorld();
    $application = m51WithdrawApplication($world);

    FinalGrade::factory()->create([
        'application_id' => $application->id,
        'is_current' => true,
        'released_at' => now(),
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.withdraw', $application->id), [
            'reason' => 'Siswa pindah domisili jauh dari perusahaan.',
        ])
        ->assertSessionHasErrors('reason');

    expect($application->fresh()->status)->toBe(ApplicationStatus::SedangPkl);
})->group('AC-23');

it('AC-24: mundur mengubah status, mengarsipkan bimbingan, dan mengakhiri penugasan', function () {
    $world = m51WithdrawWorld();
    $application = m51WithdrawApplication($world);

    $guidance = GuidanceEntry::factory()->create(['application_id' => $application->id]);
    $assignment = SupervisorAssignment::factory()->create([
        'application_id' => $application->id,
        'teacher_user_id' => User::factory(),
        'assigned_by' => $world['kaprog']->id,
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.withdraw', $application->id), [
            'reason' => 'Siswa mengundurkan diri karena alasan kesehatan.',
        ])
        ->assertRedirect();

    $fresh = $application->fresh();
    expect($fresh->status)->toBe(ApplicationStatus::Withdrawn)
        ->and($fresh->withdrawn_at)->not->toBeNull()
        ->and($fresh->withdrawn_by)->toBe($world['kaprog']->id)
        ->and($fresh->withdrawn_reason)->toBe('Siswa mengundurkan diri karena alasan kesehatan.')
        ->and($fresh->active_academic_year_id)->toBeNull();

    expect($guidance->fresh()->archived_at)->not->toBeNull();

    $ended = $assignment->fresh();
    expect($ended->ended_at)->not->toBeNull()
        ->and($ended->end_reason)->toBe('mundur');

    // A new application row is allowed because the withdrawn row frees the slot.
    $next = Application::factory()->create([
        'student_enrollment_id' => $world['enrollment']->id,
        'company_period_id' => $world['period']->id,
        'status' => ApplicationStatus::Draft->value,
    ]);

    expect($next->id)->not->toBe($fresh->id);
})->group('AC-24');
