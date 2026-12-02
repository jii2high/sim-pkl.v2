<?php

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Major;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportVersion;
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

function m61Pdf(string $name = 'laporan.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n%%EOF",
    );
}

/**
 * @return array<string, mixed>
 */
function m61World(
    ?ReportStatus $reportStatus = null,
    ApplicationStatus $applicationStatus = ApplicationStatus::SedangPkl,
): array {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory()->create(['name' => 'PT Laporan']),
        'academic_year_id' => $year->id,
    ]);

    $studentUser = User::factory()->create(['name' => 'Siswa Laporan']);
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
        'status' => $applicationStatus->value,
    ]);

    $report = $reportStatus instanceof ReportStatus
        ? Report::factory()->create([
            'application_id' => $application->id,
            'status' => $reportStatus,
            'final_part_marked_at' => now(),
        ])
        : null;

    return compact(
        'year',
        'major',
        'classroom',
        'period',
        'studentUser',
        'student',
        'application',
        'report',
    );
}

it('AC-55: unggah laporan final sebelum Bagian Akhir ditolak, sesudah ditandai step 1 terbuka', function () {
    $world = m61World();

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.store'), ['file' => m61Pdf()])
        ->assertStatus(409);

    expect(ReportVersion::query()->count())->toBe(0);

    Report::factory()->create([
        'application_id' => $world['application']->id,
        'status' => ReportStatus::MenungguUnggah,
        'final_part_marked_at' => now(),
    ]);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.store'), ['file' => m61Pdf()])
        ->assertRedirect();

    $report = Report::query()
        ->where('application_id', $world['application']->id)
        ->firstOrFail();

    expect($report->status)->toBe(ReportStatus::DalamPengesahan)
        ->and($report->current_step)->toBe(ApprovalStep::GuruPembimbing)
        ->and($report->approvals()->count())->toBe(5)
        ->and($report->approvals()->where('status', 'waiting')->count())->toBe(5)
        ->and(ReportVersion::query()->where('report_id', $report->id)->value('version_no'))->toBe(1);
})->group('AC-55');

it('AC-68: laporan Word ditolak dengan arahan ekspor PDF dan PDF diterima', function () {
    $world = m61World(ReportStatus::MenungguUnggah);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.store'), [
            'file' => UploadedFile::fake()->create(
                'laporan.docx',
                100,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ),
        ])
        ->assertSessionHasErrors([
            'file' => 'Laporan harus berformat PDF. Ekspor dokumen Word ke PDF lebih dahulu.',
        ]);

    expect(ReportVersion::query()->count())->toBe(0);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.store'), ['file' => m61Pdf()])
        ->assertRedirect();

    expect(ReportVersion::query()->count())->toBe(1);
})->group('AC-68');

it('M6.1-1: revisi Word ditolak dan revisi PDF kembali ke step yang menolak', function () {
    $world = m61World(ReportStatus::MenungguRevisi);
    $report = $world['report'];
    $report->forceFill(['current_step' => ApprovalStep::PembimbingIndustri])->save();

    $file = File::factory()->create([
        'category' => 'laporan',
        'uploaded_by' => $world['studentUser']->id,
    ]);
    Storage::disk('local')->put($file->path, '%PDF-1.4 v1');

    ReportVersion::factory()->create([
        'report_id' => $report->id,
        'version_no' => 1,
        'file_id' => $file->id,
        'uploaded_by' => $world['studentUser']->id,
    ]);

    foreach (ApprovalStep::cases() as $step) {
        ReportApproval::factory()->create([
            'report_id' => $report->id,
            'step_no' => $step->value,
            'status' => match (true) {
                $step === ApprovalStep::PembimbingIndustri => 'rejected',
                $step->value < 3 => 'approved',
                default => 'waiting',
            },
            'latest_note' => $step === ApprovalStep::PembimbingIndustri
                ? 'Lampiran belum lengkap.'
                : null,
        ]);
    }

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.revise'), [
            'file' => UploadedFile::fake()->create(
                'revisi.docx',
                100,
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ),
        ])
        ->assertSessionHasErrors([
            'file' => 'Laporan harus berformat PDF. Ekspor dokumen Word ke PDF lebih dahulu.',
        ]);

    expect(ReportVersion::query()->where('report_id', $report->id)->count())->toBe(1);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.revise'), ['file' => m61Pdf('revisi.pdf')])
        ->assertRedirect();

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::DalamPengesahan)
        ->and(ReportVersion::query()->where('report_id', $report->id)->max('version_no'))->toBe(2)
        ->and(
            $report->approvals()
                ->where('step_no', ApprovalStep::PembimbingIndustri->value)
                ->value('status'),
        )->toBe('waiting');
})->group('M6.1-1');
