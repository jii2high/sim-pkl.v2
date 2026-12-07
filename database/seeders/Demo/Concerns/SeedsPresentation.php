<?php

namespace Database\Seeders\Demo\Concerns;

use App\Enums\ApplicationStatus;
use App\Enums\FileCategory;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared helpers for the presentation seeders: one PPLG world with realistic
 * names, and letters/PDFs issued through the real actions so every screen has
 * something to show. Local only; DemoSeeder refuses production.
 */
trait SeedsPresentation
{
    protected const YEAR_CODE = '2026/2027';

    protected const YEAR_NAME = 'Tahun Ajaran 2026/2027';

    protected function presentationYear(): AcademicYear
    {
        return AcademicYear::query()->firstOrCreate(
            ['code' => self::YEAR_CODE],
            [
                'name' => self::YEAR_NAME,
                'starts_on' => '2026-07-01',
                'ends_on' => '2027-06-30',
                'is_current' => true,
                'is_locked' => false,
            ],
        );
    }

    protected function pplg(): Major
    {
        return Major::query()->where('code', 'PPLG')->firstOrFail();
    }

    protected function demoEmail(string $local): string
    {
        return Str::lower($local).'@'.User::SCHOOL_EMAIL_DOMAIN;
    }

    protected function classroom(AcademicYear $year, Major $major, string $name): Classroom
    {
        return Classroom::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'major_id' => $major->id, 'name' => $name],
            ['grade_level' => 12, 'is_active' => true],
        );
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function staff(string $email, string $name, Role $role, array $attributes = []): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => Str::lower($email)],
            array_merge([
                'name' => $name,
                'password' => 'password',
                'email_verified_at' => now(),
            ], $attributes),
        );

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        return $user;
    }

    protected function staffProfile(User $user, string $nip, string $rankTitle): void
    {
        StaffProfile::query()->updateOrCreate(
            ['user_id' => $user->id],
            ['nip' => $nip, 'rank_title' => $rankTitle],
        );
    }

    protected function assign(User $user, AcademicYear $year, ?Major $major, ?Classroom $classroom, string $role): void
    {
        AcademicStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'academic_year_id' => $year->id,
                'major_id' => $major?->id,
                'classroom_id' => $classroom?->id,
                'assignment_role' => $role,
            ],
            ['starts_at' => now()],
        );
    }

    /**
     * A student account. `$pending` mirrors Hubin's import: no password and no
     * verified email, activated later through the 24-hour activation link.
     */
    protected function student(
        string $name,
        Classroom $classroom,
        AcademicYear $year,
        bool $pending = false,
        ?string $nis = null,
    ): Student {
        $user = User::query()->updateOrCreate(
            ['email' => $this->demoEmail(Str::slug($name))],
            $pending
                ? ['name' => $name, 'password' => null, 'email_verified_at' => null]
                : ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::Siswa->value)) {
            $user->assignRole(Role::Siswa->value);
        }

        $student = Student::query()->where('user_id', $user->id)->first()
            ?? Student::factory()->create(array_filter([
                'user_id' => $user->id,
                'nis' => $nis,
            ], fn ($value): bool => $value !== null));

        StudentEnrollment::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            [
                'classroom_id' => $classroom->id,
                'attendance_no' => StudentEnrollment::query()->where('classroom_id', $classroom->id)->count() + 1,
                'status' => 'active',
                'enrolled_at' => now(),
            ],
        );

        return $student;
    }

    protected function studentBySlug(string $slug): ?Student
    {
        $user = User::query()->where('email', $this->demoEmail($slug))->first();

        return $user instanceof User
            ? Student::query()->where('user_id', $user->id)->first()
            : null;
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    protected function application(
        Student $student,
        CompanyPeriod $period,
        ApplicationStatus $status,
        array $extra = [],
    ): Application {
        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->latest('id')
            ->firstOrFail();

        return Application::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $enrollment->academic_year_id],
            array_merge([
                'student_enrollment_id' => $enrollment->id,
                'major_id' => $enrollment->classroom->major_id,
                'classroom_id' => $enrollment->classroom_id,
                'company_period_id' => $period->id,
                'status' => $status->value,
                'submitted_at' => $status === ApplicationStatus::Draft ? null : now(),
            ], $extra),
        );
    }

    protected function pdfFile(FileCategory $category, int $uploadedBy, string $name): File
    {
        $contents = (string) file_get_contents(
            base_path('docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf'),
        );

        return $this->storeFile($category, $uploadedBy, $name, 'pdf', 'application/pdf', $contents);
    }

    protected function guidanceFile(Application $application, string $name, string $extension, string $mime): File
    {
        $contents = $extension === 'pdf'
            ? (string) file_get_contents(base_path('docs/school-assets/documents/contoh-surat-pengantar-pkl.pdf'))
            : 'Dokumen bimbingan contoh untuk presentasi.';

        return $this->storeFile(
            FileCategory::Bimbingan,
            $application->student->user_id,
            $name,
            $extension,
            $mime,
            $contents,
        );
    }

    protected function storeFile(
        FileCategory $category,
        int $uploadedBy,
        string $name,
        string $extension,
        string $mime,
        string $contents,
    ): File {
        $uuid = (string) Str::uuid();
        $path = 'demo/'.now()->format('Y/m').'/'.$uuid.'.'.$extension;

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
            'category' => $category,
            'uploaded_by' => $uploadedBy,
        ]);
    }

    /**
     * BR-17: every letter prints the Kepala Sekolah signature scan. The file is
     * the school logo, good enough for a demo PDF.
     */
    protected function principalSignature(User $principal): void
    {
        $settings = app(SettingsRepository::class);
        $existing = $settings->get('principal_scan_file_id');

        if ($existing !== null && File::query()->find((int) $existing) instanceof File) {
            return;
        }

        $file = $this->storeFile(
            FileCategory::TtdKepsek,
            $principal->id,
            'ttd-kepsek.png',
            'png',
            'image/png',
            (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
        );

        $settings->put('principal_scan_file_id', $file->id, $principal->id);
    }
}
