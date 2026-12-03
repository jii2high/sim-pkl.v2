<?php

namespace Database\Seeders\Dev;

use App\Actions\Assessment\LockForm;
use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Database\Seeders\OrderedSeeder;
use Illuminate\Support\Str;

/**
 * Local-only data for the M7.3 industry-assessment gate: one PPLG company
 * period with a published industry scheme, four students under one teacher,
 * two already assessed, and an active link for the verified industry
 * supervisor. Runs after the Base seeders; DevSeeder refuses production.
 */
class IndustryAssessmentGateSeeder extends OrderedSeeder
{
    public int $priority = 233;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if (! $year instanceof AcademicYear) {
            return;
        }

        $major = Major::query()->where('code', 'PPLG')->first();

        if (! $major instanceof Major) {
            return;
        }

        $company = Company::query()->firstOrCreate(
            ['name' => 'PT Penilaian Gate'],
            ['address' => 'Jl. Penilaian No. 7, Bekasi', 'is_active' => true],
        );

        $period = CompanyPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'academic_year_id' => $year->id],
            ['is_active' => true],
        );

        $teacher = $this->teacher($year, $major);
        $signer = $this->signer($company);
        $form = $this->form($year, $major, $teacher);
        $this->scheme($year, $major, $form, $teacher);

        $classroom = Classroom::query()->firstOrCreate(
            ['academic_year_id' => $year->id, 'major_id' => $major->id, 'name' => 'XII PPLG 1'],
            ['grade_level' => 12, 'is_active' => true],
        );

        $applications = $this->students($year, $major, $classroom, $period, $teacher);

        foreach (array_slice($applications, 0, 2) as $application) {
            if ($application->assessmentSubmissions()->exists()) {
                continue;
            }

            AssessmentSubmission::query()->create([
                'form_id' => $form->id,
                'application_id' => $application->id,
                'assessor_type' => 'industry',
                'defense_schedule_id' => null,
                'external_person_id' => $signer->id,
                'component_score' => 88,
                'submitted_at' => now(),
                'locked_at' => now(),
            ]);
        }

        app(LockForm::class)->handle($form);

        $active = ExternalAccessLink::query()
            ->where('purpose', ExternalLinkKind::IndustryAssessment->value)
            ->where('company_period_id', $period->id)
            ->where('major_id', $major->id)
            ->whereNull('revoked_at')
            ->exists();

        if (! $active) {
            app(IssueLink::class)->handle(
                ExternalLinkKind::IndustryAssessment,
                $signer,
                $teacher,
                $period,
                $major,
                reason: 'seed gate penilaian industri',
            );
        }
    }

    private function teacher(AcademicYear $year, Major $major): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'guru.industri@smkn1kotabekasi.sch.id'],
            ['name' => 'Guru Penilaian Gate', 'password' => 'password', 'email_verified_at' => now()],
        );

        if (! $user->hasRole(Role::GuruPembimbing->value)) {
            $user->assignRole(Role::GuruPembimbing->value);
        }

        AcademicStaffAssignment::query()->firstOrCreate(
            [
                'user_id' => $user->id,
                'academic_year_id' => $year->id,
                'major_id' => $major->id,
                'classroom_id' => null,
                'assignment_role' => 'guru',
            ],
            ['starts_at' => now()],
        );

        return $user;
    }

    private function signer(Company $company): ExternalPerson
    {
        $person = ExternalPerson::query()->updateOrCreate(
            ['email' => 'pembimbing@penilaian-gate.test'],
            [
                'full_name' => 'Pembimbing Industri Gate',
                'organization' => $company->name,
                'email_normalized' => Str::lower('pembimbing@penilaian-gate.test'),
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $contact = CompanyContact::query()
            ->where('company_id', $company->id)
            ->where('external_person_id', $person->id)
            ->where('contact_role', 'pembimbing_industri')
            ->whereNull('ended_at')
            ->exists();

        if (! $contact) {
            CompanyContact::query()->create([
                'company_id' => $company->id,
                'external_person_id' => $person->id,
                'contact_role' => 'pembimbing_industri',
                'starts_at' => now(),
            ]);
        }

        return $person;
    }

    private function form(AcademicYear $year, Major $major, User $teacher): AssessmentForm
    {
        $form = AssessmentForm::query()->firstOrCreate(
            [
                'major_id' => $major->id,
                'academic_year_id' => $year->id,
                'assessor_type' => 'industry',
                'is_template' => false,
            ],
            [
                'title' => 'Formulir Penilaian Industri PPLG',
                'uses_time_allocation' => true,
                'has_attendance' => true,
                'has_notes' => true,
                'created_by' => $teacher->id,
            ],
        );

        if ($form->sections()->exists()) {
            return $form;
        }

        $section = $form->sections()->create(['sort_order' => 0, 'title' => 'SOFT SKILL']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 0, 'label' => 'Etika Berkomunikasi']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 1, 'label' => 'Integritas dan Disiplin']);
        $section->items()->create(['form_id' => $form->id, 'sort_order' => 2, 'label' => 'Kerja Sama Tim']);

        return $form;
    }

    private function scheme(AcademicYear $year, Major $major, AssessmentForm $form, User $teacher): GradingScheme
    {
        $scheme = GradingScheme::query()
            ->where('major_id', $major->id)
            ->where('academic_year_id', $year->id)
            ->where('status', 'published')
            ->first();

        if ($scheme instanceof GradingScheme) {
            return $scheme;
        }

        $scheme = GradingScheme::query()->create([
            'major_id' => $major->id,
            'academic_year_id' => $year->id,
            'status' => 'published',
            'published_at' => now(),
            'created_by' => $teacher->id,
        ]);

        $scheme->components()->create([
            'form_id' => $form->id,
            'label' => 'Nilai Industri',
            'weight' => '100',
            'sort_order' => 0,
        ]);

        return $scheme;
    }

    /**
     * @return list<Application>
     */
    private function students(
        AcademicYear $year,
        Major $major,
        Classroom $classroom,
        CompanyPeriod $period,
        User $teacher,
    ): array {
        $names = [
            'Siswa Gate A' => 'sedang_pkl',
            'Siswa Gate B' => 'sedang_pkl',
            'Siswa Gate C' => 'sedang_pkl',
            'Siswa Gate D' => 'sedang_pkl',
            'Siswa Gate Mundur' => 'withdrawn',
        ];

        $applications = [];

        foreach ($names as $name => $status) {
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
                [
                    'student_id' => $student->id,
                    'academic_year_id' => $year->id,
                ],
                [
                    'student_enrollment_id' => $enrollment->id,
                    'major_id' => $major->id,
                    'classroom_id' => $classroom->id,
                    'company_period_id' => $period->id,
                    'status' => $status,
                    'start_date' => now()->subMonths(2)->toDateString(),
                    'end_date' => now()->subDays(10)->toDateString(),
                ],
            );

            if ($status === 'sedang_pkl') {
                SupervisorAssignment::query()->firstOrCreate(
                    ['application_id' => $application->id, 'ended_at' => null],
                    [
                        'teacher_user_id' => $teacher->id,
                        'assigned_by' => $teacher->id,
                        'starts_at' => now(),
                    ],
                );
            }

            $applications[] = $application;
        }

        return $applications;
    }
}
