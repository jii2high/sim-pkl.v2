<?php

namespace Database\Seeders\Dev;

use App\Enums\DefenseStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\Report;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Str;

/**
 * Local-only data for the M7.4 defense gate: a published defense scheme, legit
 * students, and schedules including a deliberate clash (AC-80). DevSeeder
 * refuses production.
 */
class DefenseGateSeeder extends OrderedSeeder
{
    public int $priority = 234;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();
        $major = Major::query()->where('code', 'PPLG')->first();

        if (! $year instanceof AcademicYear || ! $major instanceof Major) {
            return;
        }

        $kaprog = $this->user('kaprog@smkn1kotabekasi.sch.id', 'Kaprog Sidang Gate', Role::Kaprog, $year, $major);
        $examinerA = $this->examiner('penguji.a@sidang-gate.test', 'Penguji A');
        $examinerB = $this->examiner('penguji.b@sidang-gate.test', 'Penguji B');

        $form = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'assessor_type' => 'defense',
                'is_template' => false,
            ],
            [
                'title' => 'Formulir Penilaian Sidang PPLG',
                'created_by' => $kaprog->id,
            ],
        );

        if (! $form->sections()->exists()) {
            $section = $form->sections()->create(['sort_order' => 0, 'title' => 'KOMPETENSI']);
            $section->items()->create(['form_id' => $form->id, 'sort_order' => 0, 'label' => 'Penguasaan Materi']);
            $section->items()->create(['form_id' => $form->id, 'sort_order' => 1, 'label' => 'Presentasi']);
        }

        $scheme = GradingScheme::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('status', 'published')
            ->first();

        if (! $scheme instanceof GradingScheme) {
            $scheme = GradingScheme::query()->create([
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'status' => 'published',
                'published_at' => now(),
                'created_by' => $kaprog->id,
            ]);
            $scheme->components()->create([
                'form_id' => $form->id,
                'label' => 'Nilai Sidang',
                'weight' => '100',
                'sort_order' => 0,
            ]);
        }

        $classroom = Classroom::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'major_id' => $major->id, 'name' => 'XII PPLG 1'],
            ['grade_level' => 12, 'is_active' => true],
        );
        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Sidang Gate'],
            ['address' => 'Jl. Sidang No. 9, Bekasi', 'is_active' => true],
        );
        $period = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['is_active' => true],
        );

        $students = [
            'Siswa Sidang A' => [$examinerA, '09:00'],
            'Siswa Sidang B' => [$examinerB, '09:00'],
            'Siswa Sidang C' => [$examinerA, '09:00'],
        ];

        $date = now()->addDays(3)->toDateString();

        foreach ($students as $name => [$examiner, $time]) {
            $application = $this->application($year, $major, $classroom, $period, $kaprog, $name);

            DefenseSchedule::query()->firstOrCreate(
                ['application_id' => $application->id, 'attempt_no' => 1],
                [
                    'examiner_external_person_id' => $examiner->id,
                    'scheduled_date' => $date,
                    'starts_at' => $time,
                    'ends_at' => '10:00',
                    'room' => 'Ruang Sidang 1',
                    'status' => DefenseStatus::Scheduled->value,
                    'scheduled_by' => $kaprog->id,
                ],
            );
        }
    }

    private function user(string $email, string $name, Role $role, AcademicYear $year, Major $major): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole($role->value)) {
            $user->assignRole($role->value);
        }

        AcademicStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'classroom_id' => null,
                'assignment_role' => $role === Role::Kaprog ? 'kaprog' : 'guru',
            ],
            ['starts_at' => now()],
        );

        return $user;
    }

    private function examiner(string $email, string $name): ExternalPerson
    {
        return ExternalPerson::query()->firstOrCreate(
            ['email' => $email],
            [
                'full_name' => $name,
                'organization' => 'Penguji Eksternal',
                'email_normalized' => Str::lower($email),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );
    }

    private function application(
        AcademicYear $year,
        Major $major,
        Classroom $classroom,
        CompanyPeriod $period,
        User $kaprog,
        string $name,
    ): Application {
        $user = User::query()->updateOrCreate(
            ['email' => Str::slug($name).'@smkn1kotabekasi.sch.id'],
            ['name' => $name, 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::Siswa->value)) {
            $user->assignRole(Role::Siswa->value);
        }

        $student = Student::query()->firstOrCreate(
            ['user_id' => $user->id],
            ['nis' => (string) fake()->unique()->numerify('##########')],
        );

        $enrollment = StudentEnrollment::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'classroom_id' => $classroom->id,
                'academic_year_id' => $year->id,
            ],
            ['attendance_no' => fake()->numberBetween(1, 36), 'status' => 'active', 'enrolled_at' => now()],
        );

        $application = Application::query()->firstOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $year->id],
            [
                'student_enrollment_id' => $enrollment->id,
                'major_id' => $major->id,
                'classroom_id' => $classroom->id,
                'company_period_id' => $period->id,
                'status' => 'sedang_pkl',
                'start_date' => now()->subMonths(2)->toDateString(),
                'end_date' => now()->addMonth()->toDateString(),
            ],
        );

        SupervisorAssignment::query()->firstOrCreate(
            ['application_id' => $application->id, 'ended_at' => null],
            ['teacher_user_id' => $kaprog->id, 'assigned_by' => $kaprog->id, 'starts_at' => now()],
        );

        Report::query()->firstOrCreate(
            ['application_id' => $application->id],
            ['status' => 'legit', 'legit_at' => now()],
        );

        return $application;
    }
}
