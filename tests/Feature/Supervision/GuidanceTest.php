<?php

use App\Enums\ApplicationStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\GuidanceEntry;
use App\Models\Major;
use App\Models\Report;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m53World(ApplicationStatus $status = ApplicationStatus::SedangPkl): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);

    $teacher = User::factory()->create(['name' => 'Guru Bimbingan']);
    $teacher->assignRole(Role::GuruPembimbing->value);
    StaffProfile::factory()->create([
        'user_id' => $teacher->id,
        'nip' => '198001012005011001',
        'rank_title' => 'Penata Muda, III/a',
    ]);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $teacher->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'guru',
    ]);

    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory()->create(['name' => 'PT Bimbingan']),
        'academic_year_id' => $year->id,
    ]);

    $studentUser = User::factory()->create(['name' => 'Siswa Bimbingan']);
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);
    $application = Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => $status->value,
    ]);

    $assignment = SupervisorAssignment::factory()->create([
        'application_id' => $application->id,
        'teacher_user_id' => $teacher->id,
        'assigned_by' => $teacher->id,
    ]);

    return compact('year', 'major', 'classroom', 'teacher', 'period', 'studentUser', 'student', 'application', 'assignment');
}

/**
 * @param  array<string, mixed>  $world
 */
function m53Entry(array $world, bool $replied = false, bool $archived = false): GuidanceEntry
{
    $file = File::factory()->create([
        'category' => 'bimbingan',
        'disk' => 'local',
        'uploaded_by' => $world['studentUser']->id,
    ]);
    Storage::disk('local')->put($file->path, '%PDF-1.4 bimbingan');

    return GuidanceEntry::factory()->create([
        'application_id' => $world['application']->id,
        'supervisor_assignment_id' => $world['assignment']->id,
        'student_file_id' => $file->id,
        'uploaded_at' => now(),
        'replied_at' => $replied ? now() : null,
        'teacher_user_id' => $replied ? $world['teacher']->id : null,
        'teacher_feedback' => $replied ? 'Perbaiki bagian metodologi.' : null,
        'archived_at' => $archived ? now() : null,
    ]);
}

it('M5.3-1: the student Bimbingan names the active supervisor', function () {
    $world = m53World();

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('guidance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/guidance/index')
            ->where('application.supervisor', 'Guru Bimbingan'));
})->group('M5.3-1');

it('AC-03: unggah bimbingan saat bukan sedang PKL ditolak meski lewat permintaan langsung', function () {
    $world = m53World(ApplicationStatus::MenungguBalasanPerusahaan);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.store'), [
            'file' => UploadedFile::fake()->create('bimbingan.pdf', 20, 'application/pdf'),
        ])
        ->assertStatus(422);

    expect(GuidanceEntry::query()->count())->toBe(0);
})->group('AC-03');

it('AC-26: Bagian Akhir ditolak pada 3 interaksi dan diizinkan pada 4', function () {
    $world = m53World();

    m53Entry($world, replied: true);
    m53Entry($world, replied: true);
    m53Entry($world, replied: true);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.final-part'))
        ->assertSessionHasErrors('final_part');

    expect(Report::query()->where('application_id', $world['application']->id)->exists())->toBeFalse();

    m53Entry($world, replied: true);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.final-part'))
        ->assertRedirect();

    $report = Report::query()->where('application_id', $world['application']->id)->firstOrFail();
    expect($report->status)->toBe(ReportStatus::MenungguUnggah)
        ->and($report->final_part_marked_at)->not->toBeNull();
})->group('AC-26');

it('AC-75: PDF tampil inline dan Word diunduh sebagai berkas asli', function () {
    $world = m53World();

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.store'), [
            'file' => UploadedFile::fake()->create('bimbingan.pdf', 20, 'application/pdf'),
        ])
        ->assertRedirect();

    $pdfEntry = GuidanceEntry::query()->latest('id')->firstOrFail();
    $pdfFile = $pdfEntry->studentFile;

    $pdfResponse = $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('files.show', ['file' => $pdfFile->uuid]));

    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->headers->get('Content-Disposition'))->toContain('inline');

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.store'), [
            'file' => UploadedFile::fake()->create(
                'bimbingan.docx',
                20,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ),
        ])
        ->assertRedirect();

    $docEntry = GuidanceEntry::query()->latest('id')->firstOrFail();
    $docFile = $docEntry->studentFile;

    $docResponse = $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('files.show', ['file' => $docFile->uuid]));

    $docResponse->assertOk();
    expect($docResponse->headers->get('Content-Disposition'))->toContain('attachment');
})->group('AC-75');

it('M5.3-1: siswa mundur tidak dapat mengunggah dan data lama tampil sebagai arsip', function () {
    $world = m53World(ApplicationStatus::Withdrawn);
    $archived = m53Entry($world, replied: true, archived: true);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('guidance.store'), [
            'file' => UploadedFile::fake()->create('bimbingan.pdf', 20, 'application/pdf'),
        ])
        ->assertStatus(422);

    expect(GuidanceEntry::query()->where('application_id', $world['application']->id)->count())->toBe(1);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('guidance.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/guidance/index')
            ->where('application.status', 'withdrawn')
            ->where('entries.0.archived_at', $archived->archived_at?->toIso8601String()));
})->group('M5.3-1');
