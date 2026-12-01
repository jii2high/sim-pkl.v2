<?php

namespace Database\Seeders\Dev;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\OrderedSeeder;

/**
 * Demo data for the M3 screen captures: one account per role and one
 * application for each state the student, Kaprog, and Walas screens show.
 * Local only; DevSeeder refuses to run in production.
 */
class ApplicationFlowSeeder extends OrderedSeeder
{
    public int $priority = 200;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first()
            ?? AcademicYear::factory()->create([
                'code' => '2026/2027',
                'name' => 'Tahun Ajaran 2026/2027',
                'is_current' => true,
            ]);

        $major = Major::query()->orderBy('id')->firstOrFail();

        $classroom = Classroom::query()->firstOrCreate(
            [
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'name' => 'XII TKJ 1',
            ],
            ['grade_level' => 12, 'is_active' => true],
        );

        $siblingClassroom = Classroom::query()->firstOrCreate(
            [
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'name' => 'XII TKJ 2',
            ],
            ['grade_level' => 12, 'is_active' => true],
        );

        $kaprog = $this->staff('Kaprog TKJ', 'kaprog', Role::Kaprog, $year, [
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => 'kaprog',
        ]);

        $this->staff('Wali Kelas XII TKJ 1', 'walas', Role::WaliKelas, $year, [
            'major_id' => null,
            'classroom_id' => $classroom->id,
            'assignment_role' => 'walas',
        ]);

        $this->staff('Hubin', 'hubin', Role::Hubin, $year, null);

        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Teknologi Nusantara'],
            [
                'address' => 'Jl. Industri Raya No. 12, Bekasi',
                'email' => 'hrd@teknologi-nusantara.test',
                'phone' => '0215550101',
                'contact_name' => 'Budi Santoso',
                'contact_phone' => '081234567890',
                'is_active' => true,
            ],
        );

        $secondCompany = Company::query()->firstOrCreate(
            ['name' => 'CV Media Kreatif'],
            [
                'address' => 'Jl. Merdeka No. 8, Bekasi',
                'email' => 'halo@mediakreatif.test',
                'contact_name' => 'Siti Aminah',
                'contact_phone' => '081298765432',
                'is_active' => true,
            ],
        );

        $period = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['quota_override' => 6, 'is_active' => true],
        );

        $secondPeriod = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $secondCompany->id, 'academic_year_id' => $year->id],
            ['quota_override' => 6, 'is_active' => true],
        );

        $draft = $this->student('Siswa Draf', 'siswa.draf', $classroom, $year);
        $waiting = $this->student('Siswa Menunggu Verifikasi', 'siswa.verifikasi', $classroom, $year);
        $gate = $this->student('Siswa Menunggu TTD', 'siswa.gate', $classroom, $year);
        $rejected = $this->student('Siswa Ditolak', 'siswa.ditolak', $classroom, $year);
        $sibling = $this->student('Siswa Kelas Lain', 'siswa.lain', $siblingClassroom, $year);

        $this->application($draft, $period, ApplicationStatus::Draft);
        $this->application($waiting, $period, ApplicationStatus::MenungguVerifikasiKaprog);
        $this->application($gate, $period, ApplicationStatus::MenungguTtdWalas);
        $rejectedApplication = $this->application($rejected, $secondPeriod, ApplicationStatus::DitolakKaprog);

        ApplicationHistory::create([
            'application_id' => $rejectedApplication->id,
            'actor_user_id' => $kaprog->id,
            'actor_role' => Role::Kaprog->value,
            'action' => 'kaprog_rejected',
            'status_from' => ApplicationStatus::MenungguVerifikasiKaprog,
            'status_to' => ApplicationStatus::DitolakKaprog,
            'note' => 'Alamat perusahaan belum lengkap dan kontak penanggung jawab belum diisi.',
        ]);

        $this->application($sibling, $secondPeriod, ApplicationStatus::MenungguVerifikasiKaprog);
    }

    /**
     * @param  array<string, mixed>|null  $assignment
     */
    private function staff(string $name, string $slug, Role $role, AcademicYear $year, ?array $assignment): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => "{$slug}@smkn1kotabekasi.sch.id"],
            ['name' => $name, 'email_verified_at' => now(), 'password' => 'password'],
        );

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        if ($assignment !== null) {
            AcademicStaffAssignment::query()->firstOrCreate(
                array_merge($assignment, [
                    'user_id' => $user->id,
                    'academic_year_id' => $year->id,
                ]),
                ['starts_at' => now()],
            );
        }

        return $user;
    }

    private function student(string $name, string $slug, Classroom $classroom, AcademicYear $year): Student
    {
        $user = User::query()->updateOrCreate(
            ['email' => "{$slug}@smkn1kotabekasi.sch.id"],
            ['name' => $name, 'email_verified_at' => now(), 'password' => 'password'],
        );

        if (! $user->hasRole(Role::Siswa->value)) {
            $user->assignRole(Role::Siswa->value);
        }

        $student = Student::query()->where('user_id', $user->id)->first()
            ?? Student::factory()->create(['user_id' => $user->id]);

        StudentEnrollment::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $year->id,
            ],
            [
                'classroom_id' => $classroom->id,
                'attendance_no' => StudentEnrollment::query()
                    ->where('classroom_id', $classroom->id)
                    ->count() + 1,
                'status' => 'active',
                'enrolled_at' => now(),
            ],
        );

        return $student;
    }

    private function application(
        Student $student,
        CompanyPeriod $period,
        ApplicationStatus $status,
    ): Application {
        $enrollment = StudentEnrollment::query()
            ->where('student_id', $student->id)
            ->firstOrFail();

        return Application::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_year_id' => $enrollment->academic_year_id,
            ],
            [
                'student_enrollment_id' => $enrollment->id,
                'major_id' => $enrollment->classroom->major_id,
                'classroom_id' => $enrollment->classroom_id,
                'company_period_id' => $period->id,
                'status' => $status->value,
                'submitted_at' => $status === ApplicationStatus::Draft ? null : now(),
            ],
        );
    }
}
