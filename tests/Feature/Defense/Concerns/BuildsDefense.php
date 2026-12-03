<?php

namespace Tests\Feature\Defense\Concerns;

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\Report;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\External\IssuedLink;

/**
 * Builds the M7.4 defense world: year, major, Kaprog, published defense scheme,
 * eligible examiners, and students with legit reports.
 */
trait BuildsDefense
{
    /**
     * @return array{
     *     year: AcademicYear, major: Major, classroom: Classroom, company: Company,
     *     period: CompanyPeriod, kaprog: User, examinerA: ExternalPerson, examinerB: ExternalPerson,
     *     form: AssessmentForm, scheme: GradingScheme
     * }
     */
    protected function defenseWorld(): array
    {
        $year = AcademicYear::factory()->create(['is_current' => true]);
        $major = Major::factory()->create(['code' => 'PPLG', 'name' => 'PPLG']);
        $classroom = Classroom::factory()->create([
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
        ]);
        $company = Company::factory()->create(['name' => 'PT Sidang Uji']);
        $period = CompanyPeriod::factory()->create([
            'company_id' => $company->id,
            'academic_year_id' => $year->id,
        ]);

        $kaprog = User::factory()->create(['name' => 'Kaprog Sidang']);
        $kaprog->assignRole(Role::Kaprog->value);
        AcademicStaffAssignment::factory()->create([
            'user_id' => $kaprog->id,
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => 'kaprog',
        ]);

        $examinerA = ExternalPerson::factory()->create([
            'full_name' => 'Penguji A',
            'email_verified_at' => now(),
        ]);
        $examinerB = ExternalPerson::factory()->create([
            'full_name' => 'Penguji B',
            'email_verified_at' => now(),
        ]);

        $form = AssessmentForm::factory()->create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'assessor_type' => 'defense',
            'is_template' => false,
            'title' => 'Formulir Penilaian Sidang',
            'created_by' => $kaprog->id,
        ]);

        $section = $form->sections()->create(['sort_order' => 0, 'title' => 'KOMPETENSI']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 0, 'label' => 'Penguasaan Materi']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 1, 'label' => 'Presentasi']);

        $scheme = GradingScheme::factory()->create([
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

        return compact('year', 'major', 'classroom', 'company', 'period', 'kaprog', 'examinerA', 'examinerB', 'form', 'scheme');
    }

    /**
     * @param  array<string, mixed>  $world
     */
    protected function defenseStudent(array $world, string $name, string $reportStatus = 'legit'): Application
    {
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
            'status' => 'sedang_pkl',
            'start_date' => now()->subMonths(2)->toDateString(),
            'end_date' => now()->addMonth()->toDateString(),
        ]);

        SupervisorAssignment::factory()->create([
            'application_id' => $application->id,
            'teacher_user_id' => $world['kaprog']->id,
            'assigned_by' => $world['kaprog']->id,
            'starts_at' => now(),
        ]);

        Report::factory()->create([
            'application_id' => $application->id,
            'status' => $reportStatus,
        ]);

        return $application;
    }

    /**
     * @param  array<string, mixed>  $world
     */
    protected function defenseLink(array $world, ExternalPerson $examiner): IssuedLink
    {
        return app(IssueLink::class)->handle(
            ExternalLinkKind::Defense,
            $examiner,
            $world['kaprog'],
            reason: 'uji',
        );
    }

    /**
     * @param  array<string, mixed>  $world
     * @return list<array{item_id: int, score: int}>
     */
    protected function defenseScorePayload(array $world, int $score): array
    {
        $rows = [];

        foreach ($world['form']->items()->get() as $item) {
            $rows[] = ['item_id' => $item->id, 'score' => $score];
        }

        return $rows;
    }
}
