<?php

use App\Actions\Letter\CancelAndReissueCompletionLetter;
use App\Actions\Letter\IssueCompletionLetter;
use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\LetterNumberSequence;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\Documents\PrincipalProfile;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
    Notification::fake();
});

/**
 * @return array<string, mixed>
 */
function completionWorld(bool $withScan = true, bool $formatReady = true, ?string $passingScore = '75.00'): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create(['name' => 'Teknik Jaringan Komputer dan Telekomunikasi']);
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-SRT',
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory()->create(['name' => 'PT Contoh Industri']),
        'academic_year_id' => $year->id,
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

    $signature = null;

    if ($withScan) {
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
    }

    app(SettingsRepository::class)->put(
        'letter_number_format.keterangan',
        $formatReady ? '421.5/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3' : 'BELUM-DIISI/{no:4}{sisipan}',
    );

    $scheme = GradingScheme::factory()->create([
        'major_id' => $major->id,
        'academic_year_id' => $year->id,
        'status' => 'published',
        'passing_score' => $passingScore,
        'created_by' => $hubin->id,
    ]);

    return compact('year', 'major', 'classroom', 'period', 'hubin', 'principal', 'signature', 'scheme');
}

/**
 * @param  array<string, mixed>  $world
 */
function completionApplication(
    array $world,
    bool $released = true,
    ?bool $isPass = true,
    ApplicationStatus $status = ApplicationStatus::SedangPkl,
    string $score = '85.00',
): Application {
    $student = Student::factory()->create();
    $student->user->assignRole(Role::Siswa->value);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    $application = Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $world['period']->id,
        'status' => $status->value,
        'start_date' => '2026-07-01',
        'end_date' => '2026-09-30',
    ]);

    FinalGrade::factory()->create([
        'application_id' => $application->id,
        'scheme_id' => $world['scheme']->id,
        'final_score' => $score,
        'is_pass' => $isPass,
        'is_current' => true,
        'finalized_by' => $world['hubin']->id,
        'released_by' => $released ? $world['hubin']->id : null,
        'released_at' => $released ? now() : null,
    ]);

    return $application;
}

/**
 * @param  array<string, mixed>  $world
 */
function completionActAsHubin(array $world): void
{
    test()->actingAs($world['hubin']);
    session(['active_role' => Role::Hubin->value]);
}

it('AC-57: a released grade issues a numbered, QR certificate that reaches Dokumen Saya', function () {
    $world = completionWorld();
    $application = completionApplication($world);
    completionActAsHubin($world);

    $letter = app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']);

    expect($letter->letter_type)->toBe(LetterType::Keterangan)
        ->and($letter->number_kind)->toBe('keterangan')
        ->and($letter->letter_number)->toContain('0001')
        ->and($letter->sequence_no)->toBe(1)
        ->and($letter->status)->toBe(LetterStatus::Berlaku)
        ->and(LetterItem::query()->where('letter_id', $letter->id)->where('application_id', $application->id)->exists())->toBeTrue()
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(1);

    $pdf = (string) Storage::disk('local')->get($letter->pdfFile->path);

    expect(str_starts_with($pdf, '%PDF-'))->toBeTrue();

    $html = view('letters.surat-keterangan', [
        'letterNumber' => $letter->letter_number,
        'issuedAt' => $letter->issued_at,
        'application' => $application->fresh(['student.user', 'major', 'classroom', 'companyPeriod.company', 'academicYear']),
        'student' => $application->student,
        'finalScore' => '85,00',
        'isPass' => true,
        'principal' => app(PrincipalProfile::class)->current(),
        'qrDataUri' => 'data:image/png;base64,QR',
        'logoDataUri' => 'data:image/png;base64,LOGO',
    ])->render();

    expect($html)->toContain($letter->letter_number)
        ->toContain($application->student->user->name)
        ->toContain('85,00')
        ->toContain('LULUS')
        ->toContain($world['major']->name)
        ->toContain('data:image/png;base64,QR');

    Notification::assertSentTo($application->student->user, InAppNotification::class);

    expect(AuditLog::query()->where('action', 'letter.completion.issued')->where('subject_id', $letter->id)->exists())->toBeTrue();

    $this->actingAs($application->student->user);
    session(['active_role' => Role::Siswa->value]);

    $this->get(route('documents.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('letters', 1)
            ->where('letters.0.number', $letter->letter_number)
            ->where('letters.0.type', 'keterangan'));
})->group('AC-57');

it('AC-57: publishing is refused while the final grade is not released', function () {
    $world = completionWorld();
    $application = completionApplication($world, released: false);
    completionActAsHubin($world);

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']))
        ->toThrow(ValidationException::class);

    expect(Letter::query()->count())->toBe(0)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number') ?? 0)->toBe(0);
})->group('AC-57');

it('AC-57: a grade below the threshold is refused', function () {
    $world = completionWorld(passingScore: '75.00');
    $application = completionApplication($world, isPass: false, score: '60.00');
    completionActAsHubin($world);

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']))
        ->toThrow(ValidationException::class);

    expect(Letter::query()->count())->toBe(0);
})->group('AC-57');

it('AC-57: a released grade without a threshold may publish', function () {
    $world = completionWorld(passingScore: null);
    $application = completionApplication($world, isPass: null);
    completionActAsHubin($world);

    $letter = app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']);

    expect($letter->exists)->toBeTrue();
})->group('AC-57');

it('AC-57: a withdrawn student is refused', function () {
    $world = completionWorld();
    $application = completionApplication($world, status: ApplicationStatus::Withdrawn);
    completionActAsHubin($world);

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']))
        ->toThrow(ValidationException::class);
})->group('AC-57');

it('M8.1-1: a placeholder keterangan format refuses publishing and points to Settings', function () {
    $world = completionWorld(formatReady: false);
    $application = completionApplication($world);
    completionActAsHubin($world);

    try {
        app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']);
        $this->fail('Expected a ValidationException.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['number_kind'][0] ?? '')->toContain('Pengaturan');
    }

    expect(Letter::query()->count())->toBe(0)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number') ?? 0)->toBe(0);
})->group('M8.1-1');

it('M8.1-2: reissuing marks the old letter digantikan and allocates a new number', function () {
    $world = completionWorld();
    $application = completionApplication($world);
    completionActAsHubin($world);

    $old = app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']);
    $oldPdf = $old->pdf_file_id;

    $new = app(CancelAndReissueCompletionLetter::class)->handle(
        $application,
        $old,
        'Nilai akhir direvisi setelah sidang ulang.',
        $world['hubin'],
    );

    $old->refresh();

    expect($old->status)->toBe(LetterStatus::Digantikan)
        ->and($old->replaced_by_letter_id)->toBe($new->id)
        ->and($old->status_reason)->toBe('Nilai akhir direvisi setelah sidang ulang.')
        ->and($old->pdf_file_id)->toBe($oldPdf)
        ->and($new->letter_number)->not->toBe($old->letter_number)
        ->and($new->sequence_no)->toBe($old->sequence_no + 1)
        ->and(AuditLog::query()->where('action', 'letter.completion.replaced')->where('subject_id', $old->id)->exists())->toBeTrue();
})->group('M8.1-2');

it('M8.1-2: a second active certificate for the same application is refused', function () {
    $world = completionWorld();
    $application = completionApplication($world);
    completionActAsHubin($world);

    app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']);

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']))
        ->toThrow(HttpException::class);
})->group('M8.1-2');

it('M8.1-3: a missing principal scan is refused with a direction', function () {
    $world = completionWorld(withScan: false);
    $application = completionApplication($world);
    completionActAsHubin($world);

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $world['hubin']))
        ->toThrow(ValidationException::class);

    expect(Letter::query()->count())->toBe(0);
});

it('M8.1-4: a failure after the number is allocated leaves no number consumed', function () {
    $world = completionWorld();
    $application = completionApplication($world);
    completionActAsHubin($world);

    // A ghost actor has no `users` row, so writing the PDF's file row (and the
    // letter itself) fails after the allocator advanced the counter; the whole
    // transaction must roll the number back.
    $ghost = new User(['name' => 'Ghost']);
    $ghost->id = 999999;

    expect(fn () => app(IssueCompletionLetter::class)->issue($application->id, $ghost))
        ->toThrow(QueryException::class);

    expect(Letter::query()->count())->toBe(0)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number') ?? 0)->toBe(0);
});
