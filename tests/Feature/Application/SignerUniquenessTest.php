<?php

use App\Actions\Application\GrantSignerException;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * One person who holds both roles for the same student: Kaprog of the major
 * and Walas of the classroom (BR-28).
 *
 * @return array<string, mixed>
 */
function signerWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-TTD',
    ]);

    $user = User::factory()->create();
    $user->assignRole([Role::Kaprog->value, Role::WaliKelas->value]);

    AcademicStaffAssignment::factory()->create([
        'user_id' => $user->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $user->id,
        'academic_year_id' => $year->id,
        'major_id' => null,
        'classroom_id' => $classroom->id,
        'assignment_role' => 'walas',
    ]);

    return compact('year', 'major', 'classroom', 'user');
}

/**
 * @param  array<string, mixed>  $world
 */
function signerApplication(array $world): Application
{
    $company = Company::factory()->create();
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $world['year']->id,
    ]);
    $studentUser = User::factory()->create();
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ]);
}

it('AC-05: satu orang tidak dapat menandatangani Gate 1 dan Gate 2 siswa yang sama', function () {
    $world = signerWorld();
    $application = signerApplication($world);

    $this->actingAs($world['user'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.verify.approve', $application->id))
        ->assertRedirect();

    expect($application->fresh()->status)
        ->toBe(ApplicationStatus::MenungguTtdWalas);

    $this->actingAs($world['user'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->patch(route('gate-ttd.approve', $application->id))
        ->assertStatus(409);

    expect($application->fresh()->status)
        ->toBe(ApplicationStatus::MenungguTtdWalas)
        ->and(ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->where('action', 'walas_approved')
            ->exists())->toBeFalse();
})->group('AC-05');

it('AC-05: pengecualian Hubin beralasan mengizinkan tanda tangan kedua', function () {
    $world = signerWorld();
    $application = signerApplication($world);

    $this->actingAs($world['user'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.verify.approve', $application->id))
        ->assertRedirect();

    $hubin = User::factory()->create();
    $hubin->assignRole(Role::Hubin->value);
    $reason = 'Hanya ada satu pejabat yang tersedia pada periode ini.';

    $this->actingAs($hubin);
    session(['active_role' => Role::Hubin->value]);

    app(GrantSignerException::class)->handle($application, $world['user'], $reason);

    $this->actingAs($world['user'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->patch(route('gate-ttd.approve', $application->id))
        ->assertRedirect();

    $history = ApplicationHistory::query()
        ->where('application_id', $application->id)
        ->where('action', 'signer_exception_granted')
        ->firstOrFail();

    expect($application->fresh()->status)
        ->toBe(ApplicationStatus::MenungguSuratPengantar)
        ->and($history->metadata['signer_user_id'])->toBe($world['user']->id)
        ->and($history->metadata['reason'])->toBe($reason)
        ->and($history->metadata['granted_by'])->toBe($hubin->id)
        ->and(DB::table('audit_logs')
            ->where('action', 'application.signer_exception_granted')
            ->where('subject_id', $application->id)
            ->value('reason'))->toBe($reason);
})->group('AC-05');
