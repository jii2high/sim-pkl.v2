<?php

use App\Enums\ApplicationStatus;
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
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m52World(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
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

    $teachers = [];

    foreach (['A', 'B'] as $label) {
        $teacher = User::factory()->create(['name' => "Guru {$label}"]);
        $teacher->assignRole(Role::GuruPembimbing->value);
        StaffProfile::factory()->create([
            'user_id' => $teacher->id,
            'nip' => '1980010120050110'.$label,
            'rank_title' => 'Penata Muda, III/a',
        ]);
        AcademicStaffAssignment::factory()->create([
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'major_id' => $major->id,
            'classroom_id' => null,
            'assignment_role' => 'guru',
        ]);
        $teachers[$label] = $teacher;
    }

    $principal = User::factory()->create(['name' => 'Drs. Kepala Sekolah, M.Pd.']);
    $principal->assignRole(Role::KepalaSekolah->value);
    StaffProfile::factory()->create([
        'user_id' => $principal->id,
        'nip' => '196801011990031001',
        'rank_title' => 'Pembina Utama Muda, IV/c',
    ]);

    $signature = File::factory()->create([
        'disk' => 'local',
        'mime_type' => 'image/png',
        'extension' => 'png',
        'original_name' => 'ttd-kepsek.png',
        'category' => 'ttd_kepsek',
    ]);
    Storage::disk('local')->put(
        $signature->path,
        (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
    );
    app(SettingsRepository::class)->put('principal_scan_file_id', $signature->id);

    $periods = [];

    foreach (['X', 'Y', 'Z'] as $label) {
        $periods[$label] = CompanyPeriod::factory()->create([
            'company_id' => Company::factory()->create(['name' => "PT Perusahaan {$label}"]),
            'academic_year_id' => $year->id,
            'quota_override' => 20,
        ]);
    }

    return compact('year', 'major', 'classroom', 'kaprog', 'teachers', 'principal', 'periods', 'signature');
}

/**
 * @param  array<string, mixed>  $world
 */
function m52Student(array $world, CompanyPeriod $period, string $name = 'Siswa Uji'): Application
{
    $user = User::factory()->create(['name' => $name]);
    $user->assignRole(Role::Siswa->value);
    $student = Student::factory()->create([
        'user_id' => $user->id,
        'address' => 'Jl. Uji No. 1',
        'nis' => '0099'.fake()->unique()->numerify('####'),
    ]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::SedangPkl->value,
    ]);
}

it('AC-02: plot baru di perusahaan Z tidak mengubah surat X dan Y', function () {
    $world = m52World();
    $teacherA = $world['teachers']['A'];

    $sx = m52Student($world, $world['periods']['X'], 'Siswa X');
    $sy = m52Student($world, $world['periods']['Y'], 'Siswa Y');
    $sz = m52Student($world, $world['periods']['Z'], 'Siswa Z');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $world['periods']['X']->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => [$sx->id],
        ])->assertRedirect();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $world['periods']['Y']->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => [$sy->id],
        ])->assertRedirect();

    $letterX = Letter::query()->where('company_period_id', $world['periods']['X']->id)->firstOrFail();
    $letterY = Letter::query()->where('company_period_id', $world['periods']['Y']->id)->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $world['periods']['Z']->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => [$sz->id],
        ])->assertRedirect();

    $letters = Letter::query()
        ->where('letter_type', LetterType::TugasPembimbing->value)
        ->get();

    expect($letters)->toHaveCount(3)
        ->and($letterX->fresh()->status)->toBe(LetterStatus::Berlaku)
        ->and($letterY->fresh()->status)->toBe(LetterStatus::Berlaku)
        ->and($letterX->fresh()->replaced_by_letter_id)->toBeNull()
        ->and($letterY->fresh()->replaced_by_letter_id)->toBeNull();

    $letterZ = $letters->firstWhere('company_period_id', $world['periods']['Z']->id);
    expect($letterZ)->not->toBeNull()
        ->and($letterZ->status)->toBe(LetterStatus::Berlaku);
})->group('AC-02');

it('AC-74: plotting has no per-teacher cap; a teacher may take several companies', function () {
    $world = m52World();
    $teacherA = $world['teachers']['A'];
    $period = $world['periods']['X'];

    $ids = [];

    for ($i = 1; $i <= 12; $i++) {
        $ids[] = m52Student($world, $period, "Siswa {$i}")->id;
    }

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $period->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => $ids,
        ])->assertRedirect()->assertSessionHasNoErrors();

    expect(SupervisorAssignment::query()
        ->whereIn('application_id', $ids)
        ->whereNull('ended_at')
        ->count())->toBe(12);

    $other = $world['periods']['Y'];
    $thirteenth = m52Student($world, $other, 'Siswa Lain');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $other->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => [$thirteenth->id],
        ])->assertRedirect()->assertSessionHasNoErrors();

    expect(SupervisorAssignment::query()
        ->where('teacher_user_id', $teacherA->id)
        ->whereNull('ended_at')
        ->count())->toBe(13);
})->group('AC-74');

it('M5.2-1: the plotting page groups companies and teacher loads', function () {
    $world = m52World();
    $teacherA = $world['teachers']['A'];
    $period = $world['periods']['X'];

    $one = m52Student($world, $period, 'Siswa Satu');
    $two = m52Student($world, $period, 'Siswa Dua');

    SupervisorAssignment::factory()->create([
        'application_id' => $one->id,
        'teacher_user_id' => $teacherA->id,
        'assigned_by' => $world['kaprog']->id,
    ]);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('plotting.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/plotting/index')
            ->has('companies', 1)
            ->where('companies.0.student_count', 2)
            ->where('companies.0.assigned_count', 1)
            ->has('companies.0.unassigned', 1)
            ->where('companies.0.unassigned.0.id', $two->id)
            ->has('teacher_loads', 1)
            ->where('teacher_loads.0.teacher.id', $teacherA->id)
            ->where('teacher_loads.0.student_count', 1)
            ->has('teachers'));
})->group('M5.2-1');

it('AC-25: ganti guru memindahkan histori dan menerbitkan ulang kedua surat', function () {
    $world = m52World();
    $teacherA = $world['teachers']['A'];
    $teacherB = $world['teachers']['B'];
    $period = $world['periods']['X'];

    $moved = m52Student($world, $period, 'Siswa Pindah');
    $stays = m52Student($world, $period, 'Siswa Tetap');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('plotting.assign'), [
            'company_period_id' => $period->id,
            'teacher_user_id' => $teacherA->id,
            'application_ids' => [$moved->id, $stays->id],
        ])->assertRedirect();

    $oldAssignment = SupervisorAssignment::query()
        ->where('application_id', $moved->id)
        ->whereNull('ended_at')
        ->firstOrFail();

    $guidance = GuidanceEntry::factory()->create([
        'application_id' => $moved->id,
        'supervisor_assignment_id' => $oldAssignment->id,
    ]);

    $letterA = Letter::query()
        ->where('supervisor_user_id', $teacherA->id)
        ->where('company_period_id', $period->id)
        ->firstOrFail();

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('plotting.replace', $moved->id), [
            'application_id' => $moved->id,
            'teacher_user_id' => $teacherB->id,
        ])->assertRedirect();

    $oldAssignment->refresh();
    expect($oldAssignment->ended_at)->not->toBeNull()
        ->and($oldAssignment->end_reason)->toBe('diganti');

    $newAssignment = SupervisorAssignment::query()
        ->where('application_id', $moved->id)
        ->whereNull('ended_at')
        ->firstOrFail();

    expect($newAssignment->teacher_user_id)->toBe($teacherB->id)
        ->and($guidance->fresh()->supervisor_assignment_id)->toBe($newAssignment->id);

    $letterA->refresh();
    expect($letterA->status)->toBe(LetterStatus::Digantikan);

    // Teacher A is re-issued without the moved student.
    $reissuedA = Letter::query()
        ->where('supervisor_user_id', $teacherA->id)
        ->where('company_period_id', $period->id)
        ->where('status', LetterStatus::Berlaku->value)
        ->firstOrFail();

    $memberIdsA = $reissuedA->items()->pluck('application_id')->all();
    expect($memberIdsA)->toBe([$stays->id])
        ->and($letterA->replaced_by_letter_id)->toBe($reissuedA->id);

    // Teacher B gets the moved student.
    $letterB = Letter::query()
        ->where('supervisor_user_id', $teacherB->id)
        ->where('company_period_id', $period->id)
        ->where('status', LetterStatus::Berlaku->value)
        ->firstOrFail();

    expect($letterB->items()->pluck('application_id')->all())->toBe([$moved->id]);
})->group('AC-25');
