<?php

namespace Database\Seeders\Dev;

use App\Enums\ApplicationStatus;
use App\Enums\ApprovalStep;
use App\Enums\FileCategory;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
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
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Local-only data for the M6 visual gate signing screens: reports waiting at
 * step 2 (Kaprog) and step 5 (Kepala Sekolah), plus one step-2 report that is
 * ineligible for bulk to show the per-item result (AC-29). Runs after
 * ReportGateSeeder; DevSeeder refuses production.
 */
class SigningGateSeeder extends OrderedSeeder
{
    public int $priority = 231;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->orderBy('id')->first();
        $classroom = $year === null
            ? null
            : Classroom::query()->where('academic_year_id', $year->id)->orderBy('id')->first();
        $teacher = User::query()->where('email', 'guru@smkn1kotabekasi.sch.id')->first();
        $kaprog = User::query()->role(Role::Kaprog->value)->first();
        $principal = User::query()->role(Role::KepalaSekolah->value)->first();

        if ($year === null || $major === null || $classroom === null
            || $teacher === null || $kaprog === null || $principal === null) {
            return;
        }

        $this->revealPasswords(['siswa.ttd2a', 'siswa.ttd2b', 'siswa.ttd5a', 'siswa.ttd5b', 'siswa.ttd2macet', 'siswa.ttd3a', 'siswa.ttd3b', 'siswa.legit']);

        $period = $this->period($year);

        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd2a', 'Siswa Antrean TTD 2A'), $teacher, $kaprog, $principal, ApprovalStep::Kaprog);
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd2b', 'Siswa Antrean TTD 2B'), $teacher, $kaprog, $principal, ApprovalStep::Kaprog);
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd5a', 'Siswa Antrean TTD 5A'), $teacher, $kaprog, $principal, ApprovalStep::KepalaSekolah);
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd5b', 'Siswa Antrean TTD 5B'), $teacher, $kaprog, $principal, ApprovalStep::KepalaSekolah);

        // External signer portal: reports waiting at step 3.
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd3a', 'Siswa TTD 3A'), $teacher, $kaprog, $principal, ApprovalStep::PembimbingIndustri);
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd3b', 'Siswa TTD 3B'), $teacher, $kaprog, $principal, ApprovalStep::PembimbingIndustri);

        // A fully signed report so the lembar pengesahan can be generated.
        $this->seedLegit($this->application($year, $major, $classroom, $period, 'siswa.legit', 'Siswa Laporan Legit'), $teacher, $kaprog, $principal);

        // Current step 2 but step 1 still waiting: bulk must report it failed.
        $this->seedReport($this->application($year, $major, $classroom, $period, 'siswa.ttd2macet', 'Siswa TTD 2 Macet'), $teacher, $kaprog, $principal, ApprovalStep::Kaprog, ineligible: true);
    }

    /**
     * @param  list<string>  $slugs
     */
    private function revealPasswords(array $slugs): void
    {
        $emails = array_map(fn (string $slug): string => $slug.'@smkn1kotabekasi.sch.id', $slugs);

        foreach (User::query()->whereIn('email', $emails)->get() as $user) {
            $user->forceFill(['password' => 'password', 'email_verified_at' => now()])->save();
        }
    }

    private function period(AcademicYear $year): CompanyPeriod
    {
        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Laporan Gate'],
            ['address' => 'Jl. Laporan No. 6, Bekasi', 'is_active' => true],
        );

        return CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['quota_override' => 20, 'is_active' => true],
        );
    }

    private function application(
        AcademicYear $year,
        Major $major,
        Classroom $classroom,
        CompanyPeriod $period,
        string $slug,
        string $name,
    ): Application {
        $user = User::query()->updateOrCreate(
            ['email' => $slug.'@smkn1kotabekasi.sch.id'],
            ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::Siswa->value)) {
            $user->assignRole(Role::Siswa->value);
        }

        $student = Student::query()->where('user_id', $user->id)->first()
            ?? Student::factory()->create(['user_id' => $user->id]);

        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->where('academic_year_id', $year->id)
            ->first()
            ?? StudentEnrollment::factory()->create([
                'student_id' => $student->id,
                'classroom_id' => $classroom->id,
                'academic_year_id' => $year->id,
            ]);

        $application = Application::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            [
                'student_enrollment_id' => $enrollment->id,
                'major_id' => $classroom->major_id,
                'classroom_id' => $classroom->id,
                'company_period_id' => $period->id,
                'status' => ApplicationStatus::SedangPkl->value,
            ],
        );

        $teacher = User::query()->where('email', 'guru@smkn1kotabekasi.sch.id')->first();
        $kaprog = User::query()->role(Role::Kaprog->value)->first();

        if ($teacher instanceof User && $kaprog instanceof User) {
            SupervisorAssignment::query()->firstOrCreate(
                [
                    'application_id' => $application->id,
                    'teacher_user_id' => $teacher->id,
                    'ended_at' => null,
                ],
                ['assigned_by' => $kaprog->id, 'starts_at' => now()],
            );
        }

        return $application;
    }

    private function seedReport(
        Application $application,
        User $teacher,
        User $kaprog,
        User $principal,
        ApprovalStep $currentStep,
        bool $ineligible = false,
    ): void {
        if (Report::query()->where('application_id', $application->id)->exists()) {
            return;
        }

        $report = Report::query()->create([
            'application_id' => $application->id,
            'status' => ReportStatus::DalamPengesahan,
            'current_step' => $currentStep->value,
            'final_part_marked_at' => now(),
        ]);

        $file = $this->reportFile($application);
        $version = ReportVersion::query()->create([
            'report_id' => $report->id,
            'version_no' => 1,
            'file_id' => $file->id,
            'sha256' => $file->sha256,
            'uploaded_by' => $application->student->user_id,
            'uploaded_at' => now(),
        ]);

        $external = ExternalPerson::query()->firstOrCreate(
            ['email_normalized' => 'pembimbing@laporan-gate.test'],
            [
                'full_name' => 'Pembimbing Industri Gate',
                'email' => 'pembimbing@laporan-gate.test',
                'organization' => 'PT Laporan Gate',
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $approvals = [
            1 => ['user' => $teacher->id, 'status' => 'approved'],
            2 => ['user' => $kaprog->id, 'status' => $currentStep->value > 2 ? 'approved' : 'waiting'],
            3 => ['external' => $external->id, 'status' => $currentStep->value > 3 ? 'approved' : 'waiting'],
            4 => ['external' => $external->id, 'status' => $currentStep->value > 4 ? 'approved' : 'waiting'],
            5 => ['user' => $principal->id, 'status' => 'waiting'],
        ];

        if ($ineligible) {
            $approvals[1]['status'] = 'waiting';
        }

        foreach (ApprovalStep::cases() as $step) {
            $row = $approvals[$step->value];
            $approved = $row['status'] === 'approved';

            ReportApproval::query()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => $row['status'],
                'method' => $approved ? 'digital' : null,
                'signed_version_id' => $approved ? $version->id : null,
                'signer_user_id' => $approved ? ($row['user'] ?? null) : null,
                'signer_external_person_id' => $approved ? ($row['external'] ?? null) : null,
                'signed_at' => $approved ? now() : null,
            ]);
        }
    }

    private function seedLegit(Application $application, User $teacher, User $kaprog, User $principal): void
    {
        if (Report::query()->where('application_id', $application->id)->exists()) {
            return;
        }

        $pembimbing = ExternalPerson::query()->firstOrCreate(
            ['email' => 'pembimbing@laporan-gate.test'],
            [
                'full_name' => 'Pembimbing Industri Gate',
                'organization' => 'PT Laporan Gate',
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
        $kepala = ExternalPerson::query()->firstOrCreate(
            ['email' => 'kepala@laporan-gate.test'],
            [
                'full_name' => 'Kepala Industri Gate',
                'organization' => 'PT Laporan Gate',
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $report = Report::query()->create([
            'application_id' => $application->id,
            'status' => ReportStatus::Legit,
            'current_step' => ApprovalStep::KepalaSekolah->value,
            'final_part_marked_at' => now(),
            'legit_at' => now(),
        ]);

        $file = $this->reportFile($application);
        $version = ReportVersion::query()->create([
            'report_id' => $report->id,
            'version_no' => 1,
            'file_id' => $file->id,
            'sha256' => $file->sha256,
            'uploaded_by' => $application->student->user_id,
            'uploaded_at' => now(),
        ]);

        $signers = [
            1 => ['user' => $teacher->id],
            2 => ['user' => $kaprog->id],
            3 => ['external' => $pembimbing->id],
            4 => ['external' => $kepala->id],
            5 => ['user' => $principal->id],
        ];

        foreach (ApprovalStep::cases() as $step) {
            $signer = $signers[$step->value];

            ReportApproval::query()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => 'approved',
                'method' => 'digital',
                'signed_version_id' => $version->id,
                'signer_user_id' => $signer['user'] ?? null,
                'signer_external_person_id' => $signer['external'] ?? null,
                'signed_at' => now(),
            ]);
        }
    }

    private function reportFile(Application $application): File
    {
        $uuid = (string) Str::uuid();
        $path = 'laporan/'.now()->format('Y/m').'/'.$uuid.'.pdf';
        $contents = (string) file_get_contents(
            base_path('docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf'),
        );

        Storage::disk('local')->put($path, $contents);

        return File::query()->create([
            'uuid' => $uuid,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'laporan-gate.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => Storage::disk('local')->size($path),
            'sha256' => hash('sha256', $contents),
            'category' => FileCategory::Laporan,
            'uploaded_by' => $application->student->user_id,
        ]);
    }
}
