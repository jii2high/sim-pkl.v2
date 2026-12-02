<?php

use App\Actions\Letter\IssueIntroductionLetter;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function documentWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create(['name' => 'Teknik Jaringan Komputer dan Telekomunikasi']);
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-DOK',
    ]);

    $hubin = User::factory()->create();
    $hubin->assignRole(Role::Hubin->value);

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

    return compact('year', 'major', 'classroom', 'hubin', 'principal', 'signature');
}

/**
 * @param  array<string, mixed>  $world
 * @return array<string, mixed>
 */
function documentStudent(array $world, string $name): array
{
    $user = User::factory()->create(['name' => $name]);
    $user->assignRole(Role::Siswa->value);

    $student = Student::factory()->create([
        'user_id' => $user->id,
        'address' => 'Jl. Uji No. 1',
        'phone' => '081234567890',
    ]);

    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory(),
        'academic_year_id' => $world['year']->id,
    ]);

    $application = Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::MenungguSuratPengantar->value,
    ]);

    $group = IntroductionGroup::factory()->create([
        'company_period_id' => $period->id,
        'academic_year_id' => $world['year']->id,
    ]);

    IntroductionGroupMember::create([
        'group_id' => $group->id,
        'application_id' => $application->id,
        'joined_at' => now(),
    ]);

    return compact('user', 'student', 'application', 'group');
}

it('M4.3-1: another student cannot see or download the letter', function () {
    $world = documentWorld();
    $owner = documentStudent($world, 'Siswa Pemilik');
    $other = documentStudent($world, 'Siswa Lain');

    test()->actingAs($world['hubin']);
    session(['active_role' => Role::Hubin->value]);

    $letter = app(IssueIntroductionLetter::class)->issue($owner['group']->id, null, '', $world['hubin']);

    $this->actingAs($owner['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('student/documents/index')
            ->has('letters', 1)
            ->where('letters.0.number', $letter->letter_number));

    $this->actingAs($other['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('letters', 0));

    $this->actingAs($other['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('letters.download', ['letter' => $letter->id]))
        ->assertNotFound();
})->group('M4.3-1');

it('M4.3-2: an issued letter downloads as a PDF', function () {
    $world = documentWorld();
    $student = documentStudent($world, 'Siswa Pemilik');

    test()->actingAs($world['hubin']);
    session(['active_role' => Role::Hubin->value]);

    $letter = app(IssueIntroductionLetter::class)->issue($student['group']->id, null, '', $world['hubin']);

    $response = $this->actingAs($student['user'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('letters.download', ['letter' => $letter->id]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect((string) $response->streamedContent())->toStartWith('%PDF-');
})->group('M4.3-2');
