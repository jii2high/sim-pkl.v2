<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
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

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m51DatesWorld(): array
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
function m51DatesApplication(array $world): Application
{
    return Application::factory()->create([
        'student_enrollment_id' => $world['enrollment']->id,
        'company_period_id' => $world['period']->id,
        'status' => ApplicationStatus::MenungguBalasanPerusahaan->value,
        'company_reply_file_id' => File::factory()->create(['category' => 'surat_balasan'])->id,
        'company_reply_uploaded_at' => now(),
    ]);
}

it('BR-18: penerimaan menyalin tanggal PKL dari tahun ajaran', function () {
    $world = m51DatesWorld();
    $application = m51DatesApplication($world);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id))
        ->assertRedirect();

    $fresh = $application->fresh();
    expect($fresh->start_date?->toDateString())->toBe('2026-07-01')
        ->and($fresh->end_date?->toDateString())->toBe('2026-12-31');
})->group('BR-18');

it('BR-18: Kaprog dapat mengubah tanggal PKL siswa', function () {
    $world = m51DatesWorld();
    $application = m51DatesApplication($world);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.accept', $application->id));

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.dates.update', $application->id), [
            'start_date' => '2026-08-01',
            'end_date' => '2026-11-30',
        ])
        ->assertRedirect();

    $fresh = $application->fresh();
    expect($fresh->start_date?->toDateString())->toBe('2026-08-01')
        ->and($fresh->end_date?->toDateString())->toBe('2026-11-30');
})->group('BR-18');

it('BR-18: tanggal selesai sebelum tanggal mulai ditolak', function () {
    $world = m51DatesWorld();
    $application = m51DatesApplication($world);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.dates.update', $application->id), [
            'start_date' => '2026-08-01',
            'end_date' => '2026-07-01',
        ])
        ->assertSessionHasErrors('end_date');
})->group('BR-18');
