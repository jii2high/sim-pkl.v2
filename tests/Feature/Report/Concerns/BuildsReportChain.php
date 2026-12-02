<?php

namespace Tests\Feature\Report\Concerns;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\File;
use App\Models\Major;
use App\Models\Report;
use App\Models\ReportApproval;
use App\Models\ReportVersion;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the users and report rows the M6 signing tests need. Requires
 * `Storage::fake('local')` and `PermissionSeeder` in the test's `beforeEach`.
 */
trait BuildsReportChain
{
    /**
     * @return array{year: AcademicYear, major: Major, classroom: Classroom, kaprog: User, teacher: User, principal: User, period: CompanyPeriod}
     */
    protected function reportChainWorld(): array
    {
        $year = AcademicYear::factory()->create(['is_current' => true]);
        $major = Major::factory()->create();
        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
        ]);

        $kaprog = User::factory()->create(['name' => 'Kaprog Uji']);
        $kaprog->assignRole(Role::Kaprog->value);
        AcademicStaffAssignment::factory()->create([
            'user_id' => $kaprog->id,
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => 'kaprog',
        ]);

        $teacher = User::factory()->create(['name' => 'Guru Uji']);
        $teacher->assignRole(Role::GuruPembimbing->value);
        AcademicStaffAssignment::factory()->create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => 'guru',
        ]);

        $principal = User::factory()->create(['name' => 'Kepsek Uji']);
        $principal->assignRole(Role::KepalaSekolah->value);

        $period = CompanyPeriod::factory()->create([
            'company_id' => Company::factory()->create(['name' => 'PT Uji']),
            'academic_year_id' => $year->id,
        ]);

        $company = Company::query()->findOrFail($period->company_id);

        return compact('year', 'major', 'classroom', 'kaprog', 'teacher', 'principal', 'period', 'company');
    }

    /**
     * @param  array<string, mixed>  $world
     * @return array{pembimbing: ExternalPerson, kepala: ExternalPerson, hubin: User}
     */
    protected function reportChainExternalSigners(array $world): array
    {
        $pembimbing = ExternalPerson::factory()->create([
            'full_name' => 'Pembimbing Uji',
            'email_verified_at' => now(),
        ]);
        $kepala = ExternalPerson::factory()->create([
            'full_name' => 'Kepala Uji',
            'email_verified_at' => now(),
        ]);

        CompanyContact::factory()->create([
            'company_id' => $world['company']->id,
            'external_person_id' => $pembimbing->id,
            'contact_role' => 'pembimbing_industri',
            'starts_at' => now(),
            'ended_at' => null,
        ]);
        CompanyContact::factory()->create([
            'company_id' => $world['company']->id,
            'external_person_id' => $kepala->id,
            'contact_role' => 'kepala_industri',
            'starts_at' => now(),
            'ended_at' => null,
        ]);

        $hubin = User::factory()->create(['name' => 'Hubin Uji']);
        $hubin->assignRole(Role::Hubin->value);

        return compact('pembimbing', 'kepala', 'hubin');
    }

    /**
     * @param  array<string, mixed>  $world
     * @param  list<ApprovalStep>  $approvedSteps
     */
    protected function reportChainReport(
        array $world,
        ReportStatus $status = ReportStatus::DalamPengesahan,
        ?ApprovalStep $currentStep = ApprovalStep::Kaprog,
        array $approvedSteps = [],
        string $studentName = 'Siswa Uji',
        int $versionNo = 1,
    ): Report {
        $studentUser = User::factory()->create(['name' => $studentName]);
        $studentUser->assignRole(Role::Siswa->value);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'classroom_id' => $world['classroom']->id,
            'academic_year_id' => $world['year']->id,
        ]);
        $application = Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'company_period_id' => $world['period']->id,
            'status' => ApplicationStatus::SedangPkl->value,
        ]);

        SupervisorAssignment::factory()->create([
            'application_id' => $application->id,
            'teacher_user_id' => $world['teacher']->id,
            'assigned_by' => $world['kaprog']->id,
        ]);

        $report = Report::factory()->create([
            'application_id' => $application->id,
            'status' => $status,
            'current_step' => $currentStep?->value,
            'final_part_marked_at' => now(),
        ]);

        $file = File::factory()->create(['category' => 'laporan']);
        Storage::disk('local')->put($file->path, '%PDF-1.4 uji');

        $version = ReportVersion::factory()->create([
            'report_id' => $report->id,
            'version_no' => $versionNo,
            'file_id' => $file->id,
        ]);

        foreach (ApprovalStep::cases() as $step) {
            $approved = in_array($step, $approvedSteps, true);

            ReportApproval::factory()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => $approved ? 'approved' : 'waiting',
                'method' => $approved ? 'digital' : null,
                'signed_version_id' => $approved ? $version->id : null,
                'signer_user_id' => $approved ? $this->reportChainSigner($step, $world) : null,
                'signed_at' => $approved ? now() : null,
            ]);
        }

        return $report;
    }

    /**
     * @param  array<string, mixed>  $world
     */
    private function reportChainSigner(ApprovalStep $step, array $world): ?int
    {
        return match ($step) {
            ApprovalStep::GuruPembimbing => $world['teacher']->id,
            ApprovalStep::Kaprog => $world['kaprog']->id,
            ApprovalStep::KepalaSekolah => $world['principal']->id,
            default => null,
        };
    }
}
