<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Http\Resources\Application\ApplicationDetailResource;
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
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array{0: AcademicYear, 1: CompanyPeriod}
 */
function m3Period(bool $locked = false): array
{
    $year = AcademicYear::factory()->create([
        'is_current' => true,
        'is_locked' => $locked,
    ]);

    return [$year, CompanyPeriod::factory()->create(['academic_year_id' => $year->id])];
}

/**
 * @return array{year: AcademicYear, major: Major, classroom: Classroom, user: User, student: Student, enrollment: StudentEnrollment, period: CompanyPeriod}
 */
function m3StudentFor(AcademicYear $year, CompanyPeriod $period): array
{
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $user->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);

    return [
        'year' => $year,
        'major' => $major,
        'classroom' => $classroom,
        'user' => $user,
        'student' => $student,
        'enrollment' => $enrollment,
        'period' => $period,
    ];
}

/**
 * @return array{year: AcademicYear, major: Major, classroom: Classroom, user: User, student: Student, enrollment: StudentEnrollment, period: CompanyPeriod}
 */
function m3Student(bool $locked = false): array
{
    [$year, $period] = m3Period($locked);

    return m3StudentFor($year, $period);
}

/**
 * @return array{user: User, student: Student, enrollment: StudentEnrollment, period: CompanyPeriod}
 */
function m3Application(array $context, ApplicationStatus $status = ApplicationStatus::MenungguVerifikasiKaprog): array
{
    $company = Company::factory()->create([
        'contact_name' => 'Budi Santoso',
        'contact_phone' => '081234567890',
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $context['year']->id,
    ]);
    $application = Application::factory()->create([
        'student_enrollment_id' => $context['enrollment']->id,
        'company_period_id' => $period->id,
        'status' => $status->value,
    ]);

    return ['application' => $application, 'company' => $company, 'period' => $period];
}

it('M3.1-1: the student Pengajuan page splits the active application from the history', function () {
    $context = m3Student();
    $active = m3Application($context, ApplicationStatus::MenungguVerifikasiKaprog);
    $cancelled = m3Application($context, ApplicationStatus::Dibatalkan);

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('applications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/applications/index')
            ->where('current.id', $active['application']->id)
            ->where('canCreate', false)
            ->has('history.data', 1)
            ->where('history.data.0.id', $cancelled['application']->id));
});

it('AC-14: periode terkunci menolak submit dengan pesan jelas', function () {
    $context = m3Student(locked: true);

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.store'), ['company_period_id' => $context['period']->id])
        ->assertSessionHasErrors([
            'company_period_id' => 'Periode PKL sedang dikunci. Pengajuan baru tidak dapat dikirim.',
        ]);

    expect(Application::query()->count())->toBe(0);
})->group('AC-14');

it('AC-14: pengajuan berjalan tidak terpengaruh saat periode dikunci', function () {
    $context = m3Student();
    $application = Application::factory()->create([
        'student_enrollment_id' => $context['enrollment']->id,
        'company_period_id' => $context['period']->id,
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ]);

    $context['year']->forceFill(['is_locked' => true])->save();

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->patch(route('applications.cancel', $application->id))
        ->assertRedirect(route('applications.index'));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Dibatalkan);
})->group('AC-14');

it('AC-18: pengajuan aktif kedua ditolak', function () {
    [$year, $period] = m3Period();

    foreach ([
        ApplicationStatus::MenungguVerifikasiKaprog,
        ApplicationStatus::MenungguTtdWalas,
        ApplicationStatus::MenungguSuratPengantar,
        ApplicationStatus::SuratPengantarTerbit,
        ApplicationStatus::MenungguBalasanPerusahaan,
    ] as $status) {
        $context = m3StudentFor($year, $period);

        Application::factory()->create([
            'student_enrollment_id' => $context['enrollment']->id,
            'company_period_id' => $period->id,
            'status' => $status->value,
        ]);

        $this->actingAs($context['user'])
            ->withSession(['active_role' => Role::Siswa->value])
            ->post(route('applications.store'), ['company_period_id' => $period->id])
            ->assertStatus(409);

        expect(Application::query()->where('student_id', $context['student']->id)->count())->toBe(1);
    }
})->group('AC-18');

it('AC-18: status tidak aktif membebaskan slot', function () {
    [$year, $period] = m3Period();

    foreach ([
        ApplicationStatus::Rejected,
        ApplicationStatus::Dibatalkan,
        ApplicationStatus::TidakAdaBalasan,
        ApplicationStatus::Withdrawn,
    ] as $status) {
        $context = m3StudentFor($year, $period);

        Application::factory()->create([
            'student_enrollment_id' => $context['enrollment']->id,
            'company_period_id' => $period->id,
            'status' => $status->value,
        ]);

        $this->actingAs($context['user'])
            ->withSession(['active_role' => Role::Siswa->value])
            ->post(route('applications.store'), ['company_period_id' => $period->id])
            ->assertRedirect();

        expect(Application::query()->where('student_id', $context['student']->id)->count())->toBe(2);
    }
})->group('AC-18');

it('AC-19: pencarian perusahaan menyamarkan kontak CP', function () {
    $context = m3Student();
    $company = Company::factory()->create([
        'name' => 'PT Budi Jaya',
        'contact_name' => 'Budi Santoso',
        'contact_phone' => '081234567890',
    ]);
    CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $context['year']->id,
    ]);

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->getJson(route('applications.companies', ['q' => 'Budi']))
        ->assertOk()
        ->assertJsonPath('data.0.id', $company->id)
        ->assertDontSee('Budi Santoso')
        ->assertDontSee('081234567890');
})->group('AC-19');

it('AC-19: detail pengajuan menyamarkan kontak CP sebelum persetujuan Kaprog', function () {
    $context = m3Student();
    $fixture = m3Application($context);

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('applications.show', $fixture['application']->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/applications/show')
            ->where('application.company.contact_name', 'B*** S******')
            ->where('application.company.contact_phone', '0812*****890'))
        ->assertDontSee('Budi Santoso');
})->group('AC-19');

it('AC-19: Kaprog melihat kontak asli', function () {
    $context = m3Student();
    $fixture = m3Application($context);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => null,
        'major_id' => $context['major']->id,
        'assignment_role' => 'kaprog',
    ]);

    $this->actingAs($kaprog);
    session(['active_role' => Role::Kaprog->value]);

    $application = $fixture['application']->fresh()->load([
        'companyPeriod.company',
        'major',
        'classroom',
        'student.user',
        'histories.actorUser',
        'introductionGroupMember.group.members',
    ]);

    $data = (new ApplicationDetailResource($application))->resolve(request());

    expect($data['company']['contact_name'])->toBe('Budi Santoso')
        ->and($data['company']['contact_phone'])->toBe('081234567890');
})->group('AC-19');

it('AC-19: siswa melihat kontak asli setelah disetujui Kaprog', function () {
    $context = m3Student();
    $fixture = m3Application($context);

    ApplicationHistory::create([
        'application_id' => $fixture['application']->id,
        'actor_user_id' => null,
        'actor_role' => Role::Kaprog->value,
        'action' => 'kaprog_approved',
        'status_from' => ApplicationStatus::MenungguVerifikasiKaprog,
        'status_to' => ApplicationStatus::MenungguTtdWalas,
    ]);

    $this->actingAs($context['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('applications.show', $fixture['application']->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/applications/show')
            ->where('application.company.contact_name', 'Budi Santoso')
            ->where('application.company.contact_phone', '081234567890'));
})->group('AC-19');
