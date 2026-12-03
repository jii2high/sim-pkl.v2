<?php

namespace Tests\Feature\Assessment\Concerns;

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;

/**
 * Builds the M7.3 industry-assessment world: one company period + major with a
 * published industry scheme, two supervising teachers, a verified industry
 * supervisor, students, and their applications.
 */
trait BuildsIndustryAssessment
{
    /**
     * @return array{
     *     year: AcademicYear, major: Major, classroom: Classroom, company: Company,
     *     period: CompanyPeriod, kaprog: User, teacherA: User, teacherB: User,
     *     signer: ExternalPerson, hubin: User, form: AssessmentForm, scheme: GradingScheme
     * }
     */
    protected function industryWorld(): array
    {
        $year = AcademicYear::factory()->create(['is_current' => true]);
        $major = Major::factory()->create(['code' => 'PPLG', 'name' => 'Pengembangan Perangkat Lunak dan GIM']);
        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
        ]);
        $company = Company::factory()->create(['name' => 'PT Industri Uji']);
        $period = CompanyPeriod::factory()->create([
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
        ]);

        $kaprog = $this->industryUser('Kaprog Uji', Role::Kaprog, $year, $major, 'kaprog');
        $teacherA = $this->industryUser('Guru A', Role::GuruPembimbing, $year, $major, 'guru');
        $teacherB = $this->industryUser('Guru B', Role::GuruPembimbing, $year, $major, 'guru');

        $signer = ExternalPerson::factory()->create([
            'full_name' => 'Pembimbing Industri Uji',
            'email_verified_at' => now(),
        ]);
        CompanyContact::factory()->create([
            'company_id' => $company->id,
            'external_person_id' => $signer->id,
            'contact_role' => 'pembimbing_industri',
            'starts_at' => now(),
            'ended_at' => null,
        ]);

        $hubin = User::factory()->create(['name' => 'Hubin Uji']);
        $hubin->assignRole(Role::Hubin->value);

        $form = AssessmentForm::factory()->create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'assessor_type' => 'industry',
            'is_template' => false,
            'title' => 'Formulir Penilaian Industri PPLG',
            'uses_time_allocation' => true,
            'has_attendance' => true,
            'has_notes' => true,
            'created_by' => $kaprog->id,
        ]);

        $section = $form->sections()->create(['sort_order' => 0, 'title' => 'SOFT SKILL']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 0, 'label' => 'Etika Berkomunikasi']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 1, 'label' => 'Integritas dan Disiplin']);

        $scheme = GradingScheme::factory()->create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'status' => 'published',
            'published_at' => now(),
            'created_by' => $kaprog->id,
        ]);
        $scheme->components()->create([
            'form_id' => $form->id,
            'label' => 'Nilai Industri',
            'weight' => '100',
            'sort_order' => 0,
        ]);

        return compact(
            'year',
            'major',
            'classroom',
            'company',
            'period',
            'kaprog',
            'teacherA',
            'teacherB',
            'signer',
            'hubin',
            'form',
            'scheme',
        );
    }

    protected function industryUser(
        string $name,
        Role $role,
        AcademicYear $year,
        Major $major,
        string $assignmentRole,
    ): User {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole($role->value);

        AcademicStaffAssignment::factory()->create([
            'user_id' => $user->id,
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => $assignmentRole,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $world
     */
    protected function industryStudent(
        array $world,
        User $teacher,
        string $name,
        string $endDate,
        string $status = 'sedang_pkl',
    ): Application {
        $user = User::factory()->create(['name' => $name]);
        $user->assignRole(Role::Siswa->value);
        $student = Student::factory()->create(['user_id' => $user->id]);

        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'classroom_id' => $world['classroom']->id,
            'academic_year_id' => $world['year']->id,
        ]);

        $application = Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'student_id' => $student->id,
            'academic_year_id' => $world['year']->id,
            'classroom_id' => $world['classroom']->id,
            'major_id' => $world['major']->id,
            'company_period_id' => $world['period']->id,
            'status' => $status,
            'start_date' => '2026-07-01',
            'end_date' => $endDate,
        ]);

        if ($status === 'sedang_pkl') {
            SupervisorAssignment::factory()->create([
                'application_id' => $application->id,
                'teacher_user_id' => $teacher->id,
                'assigned_by' => $world['kaprog']->id,
                'starts_at' => now(),
            ]);
        }

        return $application;
    }

    /**
     * @param  array<string, mixed>  $world
     * @return list<array{item_id: int, score: int|float|string, time_allocation: int|float|string|null}>
     */
    protected function industryScorePayload(array $world, int $score = 80): array
    {
        $rows = [];

        foreach ($world['form']->items()->get() as $item) {
            $rows[] = [
                'item_id' => $item->id,
                'score' => $score,
                'time_allocation' => 4,
            ];
        }

        return $rows;
    }
}
