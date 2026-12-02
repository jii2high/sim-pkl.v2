<?php

use App\Actions\Supervision\AssignSupervisor;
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
use App\Models\Letter;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m52LetterWorld(): array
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

    $teacher = User::factory()->create(['name' => 'Guru Pembimbing Uji']);
    $teacher->assignRole(Role::GuruPembimbing->value);
    StaffProfile::factory()->create([
        'user_id' => $teacher->id,
        'nip' => '198001012005011001',
        'rank_title' => 'Penata Muda, III/a',
    ]);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $teacher->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'guru',
    ]);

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

    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory()->create(['name' => 'PT Surat Tugas']),
        'academic_year_id' => $year->id,
    ]);

    return compact('year', 'major', 'classroom', 'kaprog', 'teacher', 'principal', 'period');
}

/**
 * @param  array<string, mixed>  $world
 */
function m52LetterApplication(array $world, string $name): Application
{
    $user = User::factory()->create(['name' => $name]);
    $user->assignRole(Role::Siswa->value);
    $student = Student::factory()->create([
        'user_id' => $user->id,
        'address' => 'Jl. Surat No. 1',
    ]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $world['period']->id,
        'status' => ApplicationStatus::SedangPkl->value,
    ]);
}

it('M5.2-2: nomor surat tugas memakai format tugas tanpa sisipan dan PDF tersimpan', function () {
    $world = m52LetterWorld();
    Auth::login($world['kaprog']);
    session(['active_role' => Role::Kaprog->value]);

    $application = m52LetterApplication($world, 'Siswa Satu');

    app(AssignSupervisor::class)->handle(
        $world['period']->id,
        $world['teacher']->id,
        [$application->id],
    );

    $letter = Letter::query()
        ->where('letter_type', LetterType::TugasPembimbing->value)
        ->firstOrFail();

    expect($letter->number_kind)->toBe('tugas')
        ->and($letter->sequence_suffix)->toBe('')
        ->and($letter->letter_number)->toBe('0001/KPG.11.01/SMKN.1-CADISDIK WIL 3')
        ->and($letter->status)->toBe(LetterStatus::Berlaku)
        ->and($letter->items()->count())->toBe(1);

    $pdf = $letter->pdfFile;
    expect($pdf)->not->toBeNull()
        ->and(Storage::disk('local')->exists($pdf->path))->toBeTrue()
        ->and(Storage::disk('local')->get($pdf->path))->toStartWith('%PDF-');
})->group('M5.2-2');

it('M5.2-2: satu surat berlaku per pasangan dan surat lama digantikan', function () {
    $world = m52LetterWorld();
    Auth::login($world['kaprog']);
    session(['active_role' => Role::Kaprog->value]);

    $first = m52LetterApplication($world, 'Siswa Satu');
    $second = m52LetterApplication($world, 'Siswa Dua');

    $assign = app(AssignSupervisor::class);

    $assign->handle($world['period']->id, $world['teacher']->id, [$first->id]);
    $old = Letter::query()->where('status', LetterStatus::Berlaku->value)->firstOrFail();

    $assign->handle($world['period']->id, $world['teacher']->id, [$second->id]);

    $active = Letter::query()
        ->where('company_period_id', $world['period']->id)
        ->where('supervisor_user_id', $world['teacher']->id)
        ->where('status', LetterStatus::Berlaku->value)
        ->get();

    expect($active)->toHaveCount(1)
        ->and($old->fresh()->status)->toBe(LetterStatus::Digantikan)
        ->and($old->fresh()->replaced_by_letter_id)->toBe($active->first()->id)
        ->and($active->first()->items()->pluck('application_id')->sort()->values()->all())
        ->toBe(collect([$first->id, $second->id])->sort()->values()->all())
        ->and($active->first()->fresh()->active_supervision_key)
        ->toBe($world['period']->id.':'.$world['teacher']->id);
})->group('M5.2-2');
