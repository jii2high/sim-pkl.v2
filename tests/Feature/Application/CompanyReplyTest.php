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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m51ReplyWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $company = Company::factory()->create();
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $year->id,
        'quota_override' => 6,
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
function m51ReplyApplication(array $world, ApplicationStatus $status): Application
{
    return Application::factory()->create([
        'student_enrollment_id' => $world['enrollment']->id,
        'company_period_id' => $world['period']->id,
        'status' => $status->value,
    ]);
}

it('AC-70: unggah balasan sebelum surat ditandai diserahkan ditolak 409', function () {
    $world = m51ReplyWorld();
    $application = m51ReplyApplication($world, ApplicationStatus::SuratPengantarTerbit);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.reply.upload', $application->id), [
            'file' => UploadedFile::fake()->create('balasan.pdf', 20, 'application/pdf'),
        ])
        ->assertStatus(409);

    expect($application->fresh()->company_reply_file_id)->toBeNull();
})->group('AC-70');

it('AC-70: surat ditandai diserahkan lalu balasan dapat diunggah', function () {
    $world = m51ReplyWorld();
    $application = m51ReplyApplication($world, ApplicationStatus::SuratPengantarTerbit);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->patch(route('applications.letter.delivered', $application->id))
        ->assertRedirect();

    $delivered = $application->fresh();
    expect($delivered->status)->toBe(ApplicationStatus::MenungguBalasanPerusahaan)
        ->and($delivered->letter_delivered_at)->not->toBeNull();

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.reply.upload', $application->id), [
            'file' => UploadedFile::fake()->create('balasan.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    $fresh = $application->fresh();
    expect($fresh->company_reply_file_id)->not->toBeNull()
        ->and($fresh->company_reply_uploaded_at)->not->toBeNull();

    $file = File::query()->findOrFail($fresh->company_reply_file_id);
    expect($file->category->value)->toBe('surat_balasan')
        ->and(AuditLog::query()->where('action', 'application.company_reply_uploaded')->exists())->toBeTrue();
})->group('AC-70');
