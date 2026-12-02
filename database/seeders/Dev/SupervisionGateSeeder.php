<?php

namespace Database\Seeders\Dev;

use App\Actions\Supervision\IssueVisitationLetter;
use App\Enums\ApplicationStatus;
use App\Enums\FileCategory;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\GuidanceEntry;
use App\Models\Letter;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Documents\SupervisorLetterIssuer;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Local-only data for the M5 visual gate: a supervising teacher, the principal
 * signature, issued letters, guidance threads, and a full 10-student company to
 * show the BR-12 ceiling. Not production data; DevSeeder refuses production.
 */
class SupervisionGateSeeder extends OrderedSeeder
{
    public int $priority = 220;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->orderBy('id')->first();
        $classroom = $year === null
            ? null
            : Classroom::query()->where('academic_year_id', $year->id)->orderBy('id')->first();
        $kaprog = User::query()->role(Role::Kaprog->value)->first();

        if ($year === null || $major === null || $classroom === null || $kaprog === null) {
            return;
        }

        $this->revealPasswords(['siswa.serah', 'siswa.balasan', 'siswa.kuota.penuh', 'siswa.plot.a', 'siswa.plot.b']);

        $teacher = $this->teacher($year, $major);
        $principal = $this->principal();
        $this->signature($principal);

        $plotPeriod = $this->period($year, 'CV Plotting Menanti');
        $plotApplications = $this->applicationsAt($plotPeriod, $classroom);

        foreach ($plotApplications as $application) {
            $this->assign($application, $teacher, $kaprog);
        }

        $this->issueSupervisorLetter($plotPeriod, $teacher, $kaprog);
        $this->issueVisitationLetter($plotPeriod, $teacher, $kaprog);

        $this->seedGuidance($plotApplications->first(), $teacher);
        $this->seedCeilingCompany($year, $major, $classroom, $teacher, $kaprog);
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

    private function teacher(AcademicYear $year, Major $major): User
    {
        $teacher = User::query()->updateOrCreate(
            ['email' => 'guru@smkn1kotabekasi.sch.id'],
            ['name' => 'Guru Pembimbing Gate', 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $teacher->hasRole(Role::GuruPembimbing->value)) {
            $teacher->assignRole(Role::GuruPembimbing->value);
        }

        StaffProfile::query()->updateOrCreate(
            ['user_id' => $teacher->id],
            ['nip' => '198001012005011001', 'rank_title' => 'Penata Muda, III/a'],
        );

        AcademicStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $teacher->id,
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'classroom_id' => null,
                'assignment_role' => 'guru',
            ],
            ['starts_at' => now()],
        );

        return $teacher;
    }

    private function principal(): User
    {
        $principal = User::query()->updateOrCreate(
            ['email' => 'kepsek@smkn1kotabekasi.sch.id'],
            ['name' => 'Drs. Kepala Sekolah, M.Pd.', 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $principal->hasRole(Role::KepalaSekolah->value)) {
            $principal->assignRole(Role::KepalaSekolah->value);
        }

        StaffProfile::query()->updateOrCreate(
            ['user_id' => $principal->id],
            ['nip' => '196801011990031001', 'rank_title' => 'Pembina Utama Muda, IV/c'],
        );

        return $principal;
    }

    private function signature(User $principal): void
    {
        $settings = app(SettingsRepository::class);
        $existing = $settings->get('principal_scan_file_id');

        if ($existing !== null && File::query()->find((int) $existing) instanceof File) {
            return;
        }

        $uuid = (string) Str::uuid();
        $path = 'ttd_kepsek/'.now()->format('Y/m').'/'.$uuid.'.png';
        Storage::disk('local')->put(
            $path,
            (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
        );

        $file = File::query()->create([
            'uuid' => $uuid,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'ttd-kepsek.png',
            'mime_type' => 'image/png',
            'extension' => 'png',
            'size_bytes' => Storage::disk('local')->size($path),
            'sha256' => hash('sha256', (string) Storage::disk('local')->get($path)),
            'category' => FileCategory::TtdKepsek,
            'uploaded_by' => $principal->id,
        ]);

        $settings->put('principal_scan_file_id', $file->id, $principal->id);
    }

    private function period(AcademicYear $year, string $companyName): CompanyPeriod
    {
        $company = Company::query()->firstOrCreate(
            ['name' => $companyName],
            ['address' => 'Jl. Gate No. 1, Bekasi', 'is_active' => true],
        );

        return CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['quota_override' => 20, 'is_active' => true],
        );
    }

    /**
     * @return Collection<int, Application>
     */
    private function applicationsAt(CompanyPeriod $period, Classroom $classroom): Collection
    {
        return Application::query()
            ->where('company_period_id', $period->id)
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->with(['student.user'])
            ->orderBy('id')
            ->get();
    }

    private function assign(Application $application, User $teacher, User $kaprog): void
    {
        SupervisorAssignment::query()->firstOrCreate(
            [
                'application_id' => $application->id,
                'teacher_user_id' => $teacher->id,
                'ended_at' => null,
            ],
            ['assigned_by' => $kaprog->id, 'starts_at' => now()],
        );
    }

    private function issueSupervisorLetter(CompanyPeriod $period, User $teacher, User $kaprog): void
    {
        $active = Letter::query()
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->where('company_period_id', $period->id)
            ->where('supervisor_user_id', $teacher->id)
            ->where('status', LetterStatus::Berlaku->value)
            ->exists();

        if ($active) {
            return;
        }

        app(SupervisorLetterIssuer::class)->issue($period->id, $teacher->id, $kaprog);
    }

    private function issueVisitationLetter(CompanyPeriod $period, User $teacher, User $kaprog): void
    {
        $active = Letter::query()
            ->where('letter_type', LetterType::TugasVisitasi->value)
            ->where('company_period_id', $period->id)
            ->where('supervisor_user_id', $teacher->id)
            ->where('status', LetterStatus::Berlaku->value)
            ->exists();

        if ($active) {
            return;
        }

        Auth::login($kaprog);

        try {
            app(IssueVisitationLetter::class)->handle($period->id, $teacher->id, now()->toDateString());
        } finally {
            Auth::logout();
        }
    }

    private function seedGuidance(?Application $application, User $teacher): void
    {
        if ($application === null || $application->guidanceEntries()->exists()) {
            return;
        }

        $assignment = SupervisorAssignment::query()
            ->where('application_id', $application->id)
            ->where('teacher_user_id', $teacher->id)
            ->whereNull('ended_at')
            ->first();

        $pdf = $this->guidanceFile('bimbingan-gate.pdf', 'pdf', 'application/pdf', $application);
        $docx = $this->guidanceFile('bimbingan-gate.docx', 'docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', $application);

        $entries = [
            [$pdf, true, 'Bab 1 sudah baik. Lengkapi latar belakang dan rumusan masalah.'],
            [$docx, true, 'Gunakan istilah teknis yang konsisten dan perbaiki daftar pustaka.'],
            [$pdf, true, 'Tambahkan dokumentasi kegiatan dan tabel jadwal PKL.'],
            [$pdf, false, null],
        ];

        foreach ($entries as [$file, $replied, $feedback]) {
            GuidanceEntry::query()->create([
                'application_id' => $application->id,
                'supervisor_assignment_id' => $assignment?->id,
                'student_file_id' => $file->id,
                'student_note' => $replied ? 'Mohon arahan untuk bagian ini.' : 'Mohon periksa bab terakhir.',
                'teacher_user_id' => $replied ? $teacher->id : null,
                'teacher_feedback' => $feedback,
                'uploaded_at' => now(),
                'replied_at' => $replied ? now() : null,
            ]);
        }
    }

    private function guidanceFile(string $name, string $extension, string $mime, Application $application): File
    {
        $uuid = (string) Str::uuid();
        $path = 'bimbingan/'.now()->format('Y/m').'/'.$uuid.'.'.$extension;

        $contents = $extension === 'pdf'
            ? (string) file_get_contents(base_path('docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf'))
            : 'Dokumen bimbingan contoh untuk gate.';

        Storage::disk('local')->put($path, $contents);

        return File::query()->create([
            'uuid' => $uuid,
            'disk' => 'local',
            'path' => $path,
            'original_name' => $name,
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => Storage::disk('local')->size($path),
            'sha256' => hash('sha256', $contents),
            'category' => FileCategory::Bimbingan,
            'uploaded_by' => $application->student->user_id,
        ]);
    }

    private function seedCeilingCompany(
        AcademicYear $year,
        Major $major,
        Classroom $classroom,
        User $teacher,
        User $kaprog,
    ): void {
        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Batas Sepuluh'],
            ['address' => 'Jl. Batas No. 10, Bekasi', 'is_active' => true],
        );
        $period = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['quota_override' => 20, 'is_active' => true],
        );

        if (Application::query()->where('company_period_id', $period->id)->exists()) {
            return;
        }

        for ($i = 1; $i <= 10; $i++) {
            $application = $this->makeApplication($year, $major, $classroom, $period, "Siswa Batas {$i}");
            $this->assign($application, $teacher, $kaprog);
        }

        // The 11th candidate stays unassigned so the plotting form can be tested.
        $this->makeApplication($year, $major, $classroom, $period, 'Siswa Batas Sebelas');
    }

    private function makeApplication(
        AcademicYear $year,
        Major $major,
        Classroom $classroom,
        CompanyPeriod $period,
        string $name,
    ): Application {
        $user = User::query()->create([
            'name' => $name,
            'email' => Str::slug($name).'@smkn1kotabekasi.sch.id',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);
        $user->assignRole(Role::Siswa->value);

        $student = Student::factory()->create(['user_id' => $user->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'classroom_id' => $classroom->id,
            'academic_year_id' => $year->id,
        ]);

        return Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'company_period_id' => $period->id,
            'status' => ApplicationStatus::SedangPkl->value,
        ]);
    }
}
