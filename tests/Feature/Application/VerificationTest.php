<?php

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
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * Kaprog A, Walas of classroom A, another classroom in the same major, and a
 * second major that must stay invisible.
 *
 * @return array<string, mixed>
 */
function verificationWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $otherMajor = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-A',
    ]);
    $siblingClassroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-B',
    ]);
    $otherClassroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $otherMajor->id,
        'name' => 'XII-C',
    ]);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);

    $walas = User::factory()->create();
    $walas->assignRole(Role::WaliKelas->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $walas->id,
        'academic_year_id' => $year->id,
        'major_id' => null,
        'classroom_id' => $classroom->id,
        'assignment_role' => 'walas',
    ]);

    return compact(
        'year',
        'major',
        'otherMajor',
        'classroom',
        'siblingClassroom',
        'otherClassroom',
        'kaprog',
        'walas',
    );
}

/**
 * @param  array<string, mixed>  $world
 * @param  array<string, mixed>  $overrides
 */
function verificationApplication(
    array $world,
    array $overrides = [],
    ?Classroom $classroom = null,
): Application {
    $classroom ??= $world['classroom'];

    $company = Company::factory()->create();
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $world['year']->id,
    ]);
    $studentUser = User::factory()->create();
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create(array_merge([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::MenungguTtdWalas->value,
    ], $overrides));
}

it('AC-20: catatan tolak Kaprog kurang dari 10 karakter ditolak', function () {
    $world = verificationWorld();
    $application = verificationApplication($world, [
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.verify.reject', $application->id), ['note' => 'terlalu'])
        ->assertSessionHasErrors([
            'note' => 'Catatan penolakan minimal 10 karakter.',
        ]);

    expect($application->fresh()->status)
        ->toBe(ApplicationStatus::MenungguVerifikasiKaprog)
        ->and(ApplicationHistory::query()->where('action', 'kaprog_rejected')->exists())
        ->toBeFalse();
})->group('AC-20');

it('AC-20: catatan tolak Walas kurang dari 10 karakter ditolak', function () {
    $world = verificationWorld();
    $application = verificationApplication($world);

    $this->actingAs($world['walas'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->patch(route('gate-ttd.reject', $application->id), ['note' => 'kurang'])
        ->assertSessionHasErrors('note');

    expect($application->fresh()->status)
        ->toBe(ApplicationStatus::MenungguTtdWalas);
})->group('AC-20');

it('AC-20: catatan penolakan tetap terbaca setelah siswa merevisi', function () {
    $world = verificationWorld();
    $application = verificationApplication($world, [
        'status' => ApplicationStatus::DitolakKaprog->value,
    ]);
    $note = 'Alamat perusahaan belum lengkap dan nomor kontak tidak aktif.';

    ApplicationHistory::create([
        'application_id' => $application->id,
        'actor_user_id' => $world['kaprog']->id,
        'actor_role' => Role::Kaprog->value,
        'action' => 'kaprog_rejected',
        'status_from' => ApplicationStatus::MenungguVerifikasiKaprog,
        'status_to' => ApplicationStatus::DitolakKaprog,
        'note' => $note,
    ]);

    $this->actingAs($application->student->user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->patch(route('applications.revise', $application->id))
        ->assertRedirect(route('applications.show', $application->id));

    expect($application->fresh()->status)->toBe(ApplicationStatus::Draft);

    $this->actingAs($application->student->user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('applications.show', $application->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('student/applications/show')
            ->where('application.last_rejection_note', $note)
            ->where('application.histories.0.note', $note));
})->group('AC-20');

it('M3.2-1: Kaprog hanya melihat pengajuan jurusannya', function () {
    $world = verificationWorld();
    $own = verificationApplication($world, [
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ]);
    verificationApplication($world, [
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ], $world['otherClassroom']);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('applications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/applications/index')
            ->has('applications.data', 1)
            ->where('applications.data.0.id', $own->id));
});

it('M3.2-1: Walas hanya melihat pengajuan kelasnya', function () {
    $world = verificationWorld();
    $own = verificationApplication($world);

    $siblingUser = User::factory()->create();
    $siblingUser->assignRole(Role::Siswa->value);
    $siblingStudent = Student::factory()->create(['user_id' => $siblingUser->id]);
    $siblingEnrollment = StudentEnrollment::factory()->create([
        'student_id' => $siblingStudent->id,
        'classroom_id' => $world['siblingClassroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);
    Application::factory()->create([
        'student_enrollment_id' => $siblingEnrollment->id,
        'status' => ApplicationStatus::MenungguTtdWalas->value,
    ]);

    $this->actingAs($world['walas'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('gate-ttd.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('walas/gate/index')
            ->has('items', 1)
            ->where('items.0.id', $own->id));
});

it('M3.2-1: pengajuan di luar cakupan menghasilkan 404', function () {
    $world = verificationWorld();
    $foreign = verificationApplication($world, [
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ], $world['otherClassroom']);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.verify.approve', $foreign->id))
        ->assertNotFound();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('applications.index', ['application' => $foreign->id]))
        ->assertNotFound();

    expect($foreign->fresh()->status)
        ->toBe(ApplicationStatus::MenungguVerifikasiKaprog);
});

it('M3.2-2: riwayat penolakan utuh setelah revisi dan submit ulang', function () {
    $world = verificationWorld();
    $application = verificationApplication($world, [
        'status' => ApplicationStatus::MenungguVerifikasiKaprog->value,
    ]);
    $note = 'Perusahaan belum memiliki nomor kontak yang bisa dihubungi.';

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('applications.verify.reject', $application->id), ['note' => $note])
        ->assertRedirect();

    expect($application->fresh()->status)->toBe(ApplicationStatus::DitolakKaprog);

    $this->actingAs($application->student->user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->patch(route('applications.revise', $application->id));

    $this->actingAs($application->student->user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.store'), [
            'company_period_id' => $application->company_period_id,
        ])
        ->assertRedirect();

    $application->refresh();

    expect($application->status)->toBe(ApplicationStatus::MenungguVerifikasiKaprog)
        ->and(ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->where('action', 'kaprog_rejected')
            ->where('note', $note)
            ->exists())->toBeTrue()
        ->and(ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->where('action', 'submitted')
            ->count())->toBe(1)
        ->and(ApplicationHistory::query()
            ->where('application_id', $application->id)
            ->where('action', 'revised')
            ->exists())->toBeTrue();
});
