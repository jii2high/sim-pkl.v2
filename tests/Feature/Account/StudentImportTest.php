<?php

use App\Actions\Academic\ImportStaff;
use App\Actions\Academic\ImportStudents;
use App\Enums\Role;
use App\Jobs\ProcessStaffImport;
use App\Jobs\ProcessStudentImport;
use App\Models\AcademicYear;
use App\Models\Import;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Database\Seeders\Base\MajorSeeder;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\ImportSheet;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    $this->seed(MajorSeeder::class);
    Storage::fake('local');
});

function m22ImportHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

function m22RunStudentImport(User $actor, AcademicYear $year, UploadedFile $file): Import
{
    $import = app(ImportStudents::class)->handle($file, $actor, $year);

    (new ProcessStudentImport($import->id, $year->id))->handle(app(AuditLogger::class));

    return $import->fresh();
}

it('AC-12: imports 97 of 100 rows and reports the three rejects with row numbers and reasons', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $rows = ImportSheet::studentRows(100);

    $rows[2][1] = ''; // Nama kosong (baris 4)
    $rows[54][7] = 'bukan-email'; // Email tidak valid (baris 56)
    $rows[98][3] = 'Teknik Grafika'; // Jurusan tidak dikenal (baris 100)

    $import = m22RunStudentImport(
        m22ImportHubin(),
        $year,
        ImportSheet::xlsx(ImportSheet::studentHeadings(), $rows),
    );

    expect($import->status)->toBe('partial')
        ->and($import->total_rows)->toBe(100)
        ->and($import->imported_rows)->toBe(97)
        ->and($import->failed_rows)->toBe(3)
        ->and($import->errors_json)->toHaveCount(3)
        ->and(collect($import->errors_json)->pluck('row')->all())->toBe([4, 56, 100]);

    expect(Student::query()->count())->toBe(97)
        ->and(StudentEnrollment::query()->where('academic_year_id', $year->id)->count())->toBe(97);

    $this->assertDatabaseHas('imports', [
        'id' => $import->id,
        'status' => 'partial',
        'failed_rows' => 3,
    ]);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'import.completed',
        'subject_type' => Import::class,
        'subject_id' => $import->id,
    ]);
})->group('AC-12');

it('AC-12: a row for an unknown major is rejected while its neighbours land', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);

    $rows = [
        ['1000000001', 'Siti', 'X AKL 1', 'AKL', null, null, null, 'siti@smkn1kotabekasi.sch.id'],
        ['1000000002', 'Joko', 'X AKL 1', 'Bahasa Jepang', null, null, null, 'joko@smkn1kotabekasi.sch.id'],
        ['1000000003', 'Rina', 'X AKL 1', 'AKL', null, null, null, 'rina@smkn1kotabekasi.sch.id'],
    ];

    $import = m22RunStudentImport(
        m22ImportHubin(),
        $year,
        ImportSheet::xlsx(ImportSheet::studentHeadings(), $rows),
    );

    expect($import->imported_rows)->toBe(2)
        ->and($import->failed_rows)->toBe(1)
        ->and($import->errors_json[0]['row'])->toBe(3);

    expect(Student::query()->where('nis', '1000000002')->exists())->toBeFalse();
})->group('AC-12');

it('AC-72: a repeated NIS moves the student to the new class without a duplicate', function () {
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $actor = m22ImportHubin();

    $first = [[
        '1000000001',
        'Budi',
        'X PPLG 1',
        'PPLG',
        '2000000001',
        'Jl. Mawar 1',
        '081200000001',
        'budi@smkn1kotabekasi.sch.id',
    ]];

    m22RunStudentImport($actor, $year, ImportSheet::xlsx(ImportSheet::studentHeadings(), $first));

    $usersBefore = User::query()->count();

    $second = [[
        '1000000001',
        'Budi Santoso',
        'XI PPLG 1',
        'PPLG',
        '2000000009',
        'Jl. Mawar 2',
        '081200000009',
        'budi@smkn1kotabekasi.sch.id',
    ]];

    $import = m22RunStudentImport($actor, $year, ImportSheet::xlsx(ImportSheet::studentHeadings(), $second));

    expect($import->imported_rows)->toBe(1)
        ->and(Student::query()->count())->toBe(1)
        ->and(User::query()->count())->toBe($usersBefore)
        ->and(User::query()->where('email_normalized', 'budi@smkn1kotabekasi.sch.id')->count())->toBe(1);

    $student = Student::query()->firstOrFail();
    $enrollment = StudentEnrollment::query()
        ->with('classroom')
        ->where('student_id', $student->id)
        ->where('academic_year_id', $year->id)
        ->firstOrFail();

    expect($student->nisn)->toBe('2000000009')
        ->and($student->phone)->toBe('081200000009')
        ->and($enrollment->classroom->name)->toBe('XI PPLG 1')
        ->and($student->user->name)->toBe('Budi Santoso');
})->group('AC-72');

it('M2.2-1: imports staff rows and rejects the duplicate NIP', function () {
    $actor = m22ImportHubin();

    $rows = [
        ['Bu Sari', 'sari@smkn1kotabekasi.sch.id', '198001012005012001', 'Pembina'],
        ['Pak Dedi', 'dedi@smkn1kotabekasi.sch.id', '198001012005012001', 'Penata'],
        ['Bu Ayu', 'ayu@contoh.com', '198501012010012002', 'Penata Muda'],
    ];

    $import = app(ImportStaff::class)->handle(
        ImportSheet::xlsx(ImportSheet::staffHeadings(), $rows),
        $actor,
    );

    (new ProcessStaffImport($import->id))->handle(app(AuditLogger::class));

    $import = $import->fresh();

    expect($import->status)->toBe('partial')
        ->and($import->imported_rows)->toBe(1)
        ->and($import->failed_rows)->toBe(2)
        ->and($import->errors_json[0]['row'])->toBe(3)
        ->and($import->errors_json[1]['row'])->toBe(4);

    $this->assertDatabaseHas('staff_profiles', ['nip' => '198001012005012001', 'rank_title' => 'Pembina']);
})->group('M2.2-1');

it('M2.2-1: a Hubin opens the Impor tab and a non-Hubin is refused', function () {
    AcademicYear::factory()->create(['is_current' => true]);

    $this->actingAs(m22ImportHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('academic-years.index', ['tab' => 'impor']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('hubin/academic-year/index')
            ->where('tab', 'impor')
            ->has('imports'));

    $student = User::factory()->create();
    $student->assignRole(Role::Siswa->value);

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('academic-years.index', ['tab' => 'impor']))
        ->assertForbidden();
})->group('M2.2-1');
