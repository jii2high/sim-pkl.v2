<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m51AcceptWorld(int $quota = 6): array
{
    $year = AcademicYear::factory()->create([
        'is_current' => true,
        'starts_on' => '2026-07-01',
        'ends_on' => '2026-12-31',
    ]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $company = Company::factory()->create();
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $year->id,
        'quota_override' => $quota,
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

    return compact('year', 'major', 'classroom', 'company', 'period', 'kaprog', 'studentUser', 'student', 'enrollment');
}

/**
 * @param  array<string, mixed>  $world
 */
function m51AcceptApplication(array $world, ApplicationStatus $status, bool $withReply = false): Application
{
    $replyId = null;

    if ($withReply) {
        $replyId = File::factory()->create([
            'category' => 'surat_balasan',
            'uploaded_by' => $world['studentUser']->id,
        ])->id;
    }

    return Application::factory()->create([
        'student_enrollment_id' => $world['enrollment']->id,
        'company_period_id' => $world['period']->id,
        'status' => $status->value,
        'company_reply_file_id' => $replyId,
        'company_reply_uploaded_at' => $replyId === null ? null : now(),
    ]);
}

/**
 * A different student in the same classroom and period, so BR-01 stays valid
 * while the period fills up.
 *
 * @param  array<string, mixed>  $world
 */
function m51OtherStudentApplication(array $world, ApplicationStatus $status): Application
{
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $world['period']->id,
        'status' => $status->value,
    ]);
}

it('AC-78: penerimaan tanpa surat balasan ditolak dengan petunjuk', function () {
    $world = m51AcceptWorld();
    $application = m51AcceptApplication($world, ApplicationStatus::MenungguBalasanPerusahaan);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id))
        ->assertSessionHasErrors('company_reply');

    expect($application->fresh()->status)->toBe(ApplicationStatus::MenungguBalasanPerusahaan);
})->group('AC-78');

it('AC-22: kuota penuh menolak tanpa alasan, menerima dan mencatat alasan saat diisi', function () {
    $world = m51AcceptWorld(quota: 1);

    // The period already holds one active student.
    m51OtherStudentApplication($world, ApplicationStatus::SedangPkl);

    $application = m51AcceptApplication($world, ApplicationStatus::MenungguBalasanPerusahaan, withReply: true);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id))
        ->assertSessionHasErrors('override_reason');

    expect($application->fresh()->status)->toBe(ApplicationStatus::MenungguBalasanPerusahaan);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id), [
            'override_reason' => 'Perusahaan meminta tambahan siswa dari jurusan ini.',
        ])
        ->assertRedirect();

    $fresh = $application->fresh();
    expect($fresh->status)->toBe(ApplicationStatus::SedangPkl)
        ->and($fresh->accept_override_reason)->toBe('Perusahaan meminta tambahan siswa dari jurusan ini.')
        ->and($fresh->accepted_at)->not->toBeNull();

    $audit = AuditLog::query()->where('action', 'application.accepted')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->reason)->toBe('Perusahaan meminta tambahan siswa dari jurusan ini.');
})->group('AC-22');

it('AC-22: penerimaan di bawah kuota tidak membutuhkan alasan', function () {
    $world = m51AcceptWorld(quota: 6);
    $application = m51AcceptApplication($world, ApplicationStatus::MenungguBalasanPerusahaan, withReply: true);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id))
        ->assertRedirect();

    expect($application->fresh()->status)->toBe(ApplicationStatus::SedangPkl)
        ->and($application->fresh()->accept_override_reason)->toBeNull();
})->group('AC-22');

it('M5.1-2: tombol Terima nonaktif dengan alasan sampai balasan ada', function () {
    $world = m51AcceptWorld();
    $withoutReply = m51AcceptApplication($world, ApplicationStatus::MenungguBalasanPerusahaan);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('applications.index', ['tab' => 'penerimaan']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/applications/index')
            ->where('acceptance.data.0.can.accept', false)
            ->where('acceptance.data.0.can.reject', true)
            ->where('acceptance.data.0.can.no_reply', true)
            ->where('acceptance.data.0.can.accept_reason', 'Tombol aktif setelah surat balasan diunggah.'));
})->group('AC-78');
