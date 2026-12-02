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
 * Local-only data for the M6 visual gate: one student for each state the
 * `/laporan` screen shows. Depends on SupervisionGateSeeder (current year,
 * teacher, Kaprog), which runs first. DevSeeder refuses production.
 */
class ReportGateSeeder extends OrderedSeeder
{
    public int $priority = 230;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->orderBy('id')->first();
        $classroom = $year === null
            ? null
            : Classroom::query()->where('academic_year_id', $year->id)->orderBy('id')->first();
        $teacher = User::query()->where('email', 'guru@smkn1kotabekasi.sch.id')->first();
        $kaprog = User::query()->role(Role::Kaprog->value)->first();

        if ($year === null || $major === null || $classroom === null || $teacher === null || $kaprog === null) {
            return;
        }

        $this->revealPasswords([
            'siswa.unggah',
            'siswa.pengesahan1',
            'siswa.pengesahan2',
            'siswa.revisi',
        ]);

        $period = $this->period($year);

        $this->seedReport(
            $this->application($year, $major, $classroom, $period, 'siswa.unggah', 'Siswa Unggah Laporan'),
            $teacher,
            $kaprog,
            ReportStatus::MenungguUnggah,
            null,
        );

        $this->seedReport(
            $this->application($year, $major, $classroom, $period, 'siswa.pengesahan1', 'Siswa Pengesahan Satu'),
            $teacher,
            $kaprog,
            ReportStatus::DalamPengesahan,
            ApprovalStep::GuruPembimbing,
        );

        $this->seedReport(
            $this->application($year, $major, $classroom, $period, 'siswa.pengesahan2', 'Siswa Pengesahan Dua'),
            $teacher,
            $kaprog,
            ReportStatus::DalamPengesahan,
            ApprovalStep::Kaprog,
        );

        $this->seedReport(
            $this->application($year, $major, $classroom, $period, 'siswa.revisi', 'Siswa Revisi Laporan'),
            $teacher,
            $kaprog,
            ReportStatus::MenungguRevisi,
            ApprovalStep::PembimbingIndustri,
            ApprovalStep::PembimbingIndustri,
        );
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
        ReportStatus $status,
        ?ApprovalStep $currentStep,
        ?ApprovalStep $rejectedStep = null,
    ): void {
        if (Report::query()->where('application_id', $application->id)->exists()) {
            return;
        }

        $report = Report::query()->create([
            'application_id' => $application->id,
            'status' => $status,
            'current_step' => $currentStep?->value,
            'final_part_marked_at' => now(),
        ]);

        if (! $currentStep instanceof ApprovalStep) {
            return;
        }

        $file = $this->reportFile($application, 'laporan-gate.pdf');

        $version = ReportVersion::query()->create([
            'report_id' => $report->id,
            'version_no' => 1,
            'file_id' => $file->id,
            'sha256' => $file->sha256,
            'uploaded_by' => $application->student->user_id,
            'uploaded_at' => now(),
        ]);

        $signers = [
            1 => $teacher->id,
            2 => $kaprog->id,
        ];

        foreach (ApprovalStep::cases() as $step) {
            $isApproved = $rejectedStep instanceof ApprovalStep
                ? $step->value < $rejectedStep->value
                : $currentStep->value > $step->value;

            $isRejected = $rejectedStep instanceof ApprovalStep
                && $step->value === $rejectedStep->value;

            ReportApproval::query()->create([
                'report_id' => $report->id,
                'step_no' => $step->value,
                'status' => $isRejected ? 'rejected' : ($isApproved ? 'approved' : 'waiting'),
                'method' => $isApproved ? 'digital' : null,
                'signed_version_id' => $isApproved ? $version->id : null,
                'signer_user_id' => $isApproved ? ($signers[$step->value] ?? null) : null,
                'signed_at' => $isApproved ? now() : null,
                'latest_note' => $isRejected
                    ? 'Perbaiki format daftar isi dan lengkapi lampiran.'
                    : null,
            ]);
        }
    }

    private function reportFile(Application $application, string $name): File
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
            'original_name' => $name,
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => Storage::disk('local')->size($path),
            'sha256' => hash('sha256', $contents),
            'category' => FileCategory::Laporan,
            'uploaded_by' => $application->student->user_id,
        ]);
    }
}
