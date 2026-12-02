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
use App\Models\Letter;
use App\Models\LetterDocument;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function m54World(bool $assignTeacher = true): array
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

    $teacher = User::factory()->create(['name' => 'Guru Visitasi']);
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
        'company_id' => Company::factory()->create(['name' => 'PT Visitasi']),
        'academic_year_id' => $year->id,
    ]);

    $studentUser = User::factory()->create(['name' => 'Siswa Visitasi']);
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);
    $application = Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::SedangPkl->value,
    ]);

    if ($assignTeacher) {
        SupervisorAssignment::factory()->create([
            'application_id' => $application->id,
            'teacher_user_id' => $teacher->id,
            'assigned_by' => $kaprog->id,
        ]);
    }

    return compact('year', 'major', 'classroom', 'kaprog', 'teacher', 'principal', 'period', 'application');
}

it('AC-43: guru di luar bimbingan perusahaan ditolak menerbitkan surat visitasi', function () {
    $world = m54World(assignTeacher: false);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('visitation.store'), [
            'company_period_id' => $world['period']->id,
            'teacher_user_id' => $world['teacher']->id,
            'start_date' => now()->addDay()->toDateString(),
        ])
        ->assertSessionHasErrors('teacher_user_id');

    expect(Letter::query()->where('letter_type', LetterType::TugasVisitasi->value)->count())->toBe(0);
})->group('AC-43');

it('AC-43: surat visitasi berlaku 7 hari sampai 23:59:59 dan dokumentasi tersimpan', function () {
    $world = m54World();
    $start = Carbon::parse('2026-12-03');

    $this->travelTo('2026-12-02 09:00:00');

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('visitation.store'), [
            'company_period_id' => $world['period']->id,
            'teacher_user_id' => $world['teacher']->id,
            'start_date' => $start->toDateString(),
        ])
        ->assertRedirect();

    $letter = Letter::query()->where('letter_type', LetterType::TugasVisitasi->value)->firstOrFail();

    expect($letter->valid_from?->toDateString())->toBe('2026-12-03')
        ->and($letter->valid_until?->toDateTimeString())->toBe('2026-12-09 23:59:59')
        ->and($letter->items()->count())->toBe(1);

    $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('visitation.document.store', $letter->id), [
            'image' => UploadedFile::fake()->create('visit.jpg', 100, 'image/jpeg'),
        ])
        ->assertRedirect();

    expect(LetterDocument::query()->where('letter_id', $letter->id)->count())->toBe(1);
})->group('AC-43');

it('M5.4-1: kedaluwarsa dinilai saat dibaca dan surat kedaluwarsa tidak menerima dokumentasi', function () {
    $world = m54World();

    $pdf = File::factory()->create(['category' => 'surat']);
    $signature = File::factory()->create(['category' => 'ttd_kepsek']);

    $letter = Letter::create([
        'letter_type' => LetterType::TugasVisitasi,
        'number_kind' => 'tugas',
        'academic_year_id' => $world['year']->id,
        'company_period_id' => $world['period']->id,
        'supervisor_user_id' => $world['teacher']->id,
        'sequence_no' => 99,
        'sequence_suffix' => '',
        'letter_number' => '0099/KPG.11.01/SMKN.1-CADISDIK WIL 3',
        'verification_token_hash' => hash('sha256', 'expired-token'),
        'status' => LetterStatus::Berlaku,
        'valid_from' => now()->subDay()->startOfDay(),
        'valid_until' => now()->subMinute(),
        'pdf_file_id' => $pdf->id,
        'principal_signature_file_id' => $signature->id,
        'issued_at' => now()->subDays(2),
        'issued_by' => $world['kaprog']->id,
    ]);

    $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->get(route('surat-tugas.index', ['tab' => 'visitasi']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('guru/surat-tugas/index')
            ->where('visitations.0.is_active', false)
            ->where('visitations.0.remaining_days', 0));

    $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('visitation.document.store', $letter->id), [
            'image' => UploadedFile::fake()->create('visit.jpg', 100, 'image/jpeg'),
        ])
        ->assertSessionHasErrors('image');

    expect(LetterDocument::query()->where('letter_id', $letter->id)->count())->toBe(0);
})->group('M5.4-1');
