<?php

use App\Actions\Application\ApproveByWalas;
use App\Actions\Letter\CancelAndReissueLetter;
use App\Actions\Letter\IssueIntroductionLetter;
use App\Enums\ApplicationStatus;
use App\Enums\LetterStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\LetterItem;
use App\Models\LetterNumberSequence;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\Documents\PrincipalProfile;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function letterWorld(bool $withScan = true): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create(['name' => 'Teknik Jaringan Komputer dan Telekomunikasi']);
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-SRT',
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory(),
        'academic_year_id' => $year->id,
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

    return compact('year', 'major', 'classroom', 'period', 'walas', 'hubin', 'principal', 'signature');
}

/**
 * @param  array<string, mixed>  $world
 */
function letterApplication(array $world, ?CompanyPeriod $period = null): Application
{
    $student = Student::factory()->create([
        'address' => 'Jl. Uji No. 1',
        'phone' => '081234567890',
    ]);

    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => ($period ?? $world['period'])->id,
        'status' => ApplicationStatus::MenungguTtdWalas->value,
    ]);
}

/**
 * @param  array<string, mixed>  $world
 */
function letterApprove(array $world, Application $application): void
{
    test()->actingAs($world['walas']);
    session(['active_role' => Role::WaliKelas->value]);

    app(ApproveByWalas::class)->handle($application);
}

/**
 * @param  array<string, mixed>  $world
 */
function letterActAsHubin(array $world): void
{
    test()->actingAs($world['hubin']);
    session(['active_role' => Role::Hubin->value]);
}

it('AC-16: refuses before a number is used and succeeds after the scan is uploaded', function () {
    $world = letterWorld(withScan: false);
    $application = letterApplication($world);
    letterApprove($world, $application);

    $group = IntroductionGroup::query()->where('company_period_id', $world['period']->id)->firstOrFail();
    letterActAsHubin($world);

    expect(fn () => app(IssueIntroductionLetter::class)->issue($group->id, null, '', $world['hubin']))
        ->toThrow(ValidationException::class);

    expect(Letter::query()->count())->toBe(0)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number') ?? 0)->toBe(0);

    $signature = File::factory()->create([
        'disk' => 'local',
        'mime_type' => 'image/png',
        'extension' => 'png',
        'category' => 'ttd_kepsek',
    ]);
    Storage::disk('local')->put(
        $signature->path,
        (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
    );
    app(SettingsRepository::class)->put('principal_scan_file_id', $signature->id);

    $letter = app(IssueIntroductionLetter::class)->issue($group->id, null, '', $world['hubin']);

    expect($letter->exists)->toBeTrue()
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(1);
})->group('AC-16');

it('AC-21: a late student gets a new group, new number, and leaves the old letter untouched', function () {
    $world = letterWorld();
    $first = letterApplication($world);
    letterApprove($world, $first);

    $firstGroup = IntroductionGroup::query()->where('company_period_id', $world['period']->id)->firstOrFail();
    letterActAsHubin($world);

    $old = app(IssueIntroductionLetter::class)->issue($firstGroup->id, null, '', $world['hubin']);

    $late = letterApplication($world);
    letterApprove($world, $late);

    $lateGroup = IntroductionGroup::query()
        ->where('company_period_id', $world['period']->id)
        ->whereKeyNot($firstGroup->id)
        ->firstOrFail();

    $fresh = app(IssueIntroductionLetter::class)->issue($lateGroup->id, null, '', $world['hubin']);

    expect($fresh->letter_number)->not->toBe($old->letter_number)
        ->and($fresh->sequence_no)->toBe($old->sequence_no + 1)
        ->and($old->fresh()->letter_number)->toBe($old->letter_number)
        ->and($old->fresh()->pdf_file_id)->toBe($old->pdf_file_id)
        ->and($old->fresh()->status)->toBe(LetterStatus::Berlaku)
        ->and($firstGroup->fresh()->letter_id)->toBe($old->id)
        ->and(LetterItem::query()->where('letter_id', $old->id)->count())->toBe(1);
})->group('AC-21');

it('AC-73: seven students split into groups of six and one, each letter at most six', function () {
    $world = letterWorld();
    $applications = collect(range(1, 7))->map(fn () => letterApplication($world));

    foreach ($applications as $application) {
        letterApprove($world, $application);
    }

    $groups = IntroductionGroup::query()
        ->where('company_period_id', $world['period']->id)
        ->orderBy('id')
        ->get();

    expect($groups)->toHaveCount(2)
        ->and($groups[0]->members()->count())->toBe(6)
        ->and($groups[1]->members()->count())->toBe(1);

    letterActAsHubin($world);

    $letters = [
        app(IssueIntroductionLetter::class)->issue($groups[0]->id, null, '', $world['hubin']),
        app(IssueIntroductionLetter::class)->issue($groups[1]->id, null, '', $world['hubin']),
    ];

    expect(LetterItem::query()->where('letter_id', $letters[0]->id)->count())->toBe(6)
        ->and(LetterItem::query()->where('letter_id', $letters[1]->id)->count())->toBe(1)
        ->and($letters[0]->letter_number)->not->toBe($letters[1]->letter_number);
})->group('AC-73');

it('M4.2-1: the letter keeps six rows, the official major, KET, plan, signature, and QR', function () {
    $world = letterWorld();
    $application = letterApplication($world);
    letterApprove($world, $application);
    letterActAsHubin($world);

    $group = IntroductionGroup::query()->where('company_period_id', $world['period']->id)->firstOrFail();
    $letter = app(IssueIntroductionLetter::class)->issue($group->id, null, '', $world['hubin']);

    $student = $application->fresh()->student;
    $principal = app(PrincipalProfile::class)->current();

    $html = view('letters.surat-pengantar', [
        'letterNumber' => $letter->letter_number,
        'issuedAt' => $letter->issued_at,
        'company' => $world['period']->company,
        'members' => $group->members()->with(['application.student.user', 'application.major'])->get(),
        'academicYear' => $world['year'],
        'principal' => $principal,
        'qrDataUri' => 'data:image/png;base64,QR',
        'logoDataUri' => 'data:image/png;base64,LOGO',
    ])->render();

    $pdf = (string) Storage::disk('local')->get($letter->pdfFile->path);

    expect($html)->toContain($letter->letter_number)
        ->toContain('KOMP.KEAHLIAN')
        ->toContain((string) $student->address)
        ->toContain((string) $student->phone)
        ->toContain($world['major']->name)
        ->toContain($world['year']->starts_on->translatedFormat('F Y'))
        ->toContain($world['year']->ends_on->translatedFormat('F Y'))
        ->toContain($principal['signature_data_uri'])
        ->toContain('data:image/png;base64,QR')
        ->and(substr_count($html, 'class="member-row"'))->toBe(6)
        ->and(str_starts_with($pdf, '%PDF-'))->toBeTrue()
        ->and(strlen($pdf))->toBeGreaterThan(10_000);
})->group('M4.2-1');

it('M4.2-2: the principal block reads name, rank, and NIP from the staff profile', function () {
    $world = letterWorld();
    $application = letterApplication($world);
    letterApprove($world, $application);

    $principal = app(PrincipalProfile::class)->current();

    expect($principal['name'])->toBe($world['principal']->name)
        ->and($principal['rank_title'])->toBe('Pembina Utama Muda, IV/c')
        ->and($principal['nip'])->toBe('196801011990031001')
        ->and($principal['signature_file_id'])->toBe($world['signature']->id);
})->group('M4.2-2');

it('M4.2-3: cancelling marks the old letter digantikan and the verification page reports it', function () {
    $world = letterWorld();
    $application = letterApplication($world);
    letterApprove($world, $application);
    letterActAsHubin($world);

    $group = IntroductionGroup::query()->where('company_period_id', $world['period']->id)->firstOrFail();
    $old = app(IssueIntroductionLetter::class)->issue($group->id, null, '', $world['hubin']);
    $oldPdf = $old->pdf_file_id;

    $new = app(CancelAndReissueLetter::class)->handle(
        $group->fresh(),
        'Daftar siswa berubah karena ada siswa susulan.',
        $world['hubin'],
    );

    $old->refresh();

    expect($old->status)->toBe(LetterStatus::Digantikan)
        ->and($old->replaced_by_letter_id)->toBe($new->id)
        ->and($old->pdf_file_id)->toBe($oldPdf)
        ->and($old->status_reason)->toBe('Daftar siswa berubah karena ada siswa susulan.')
        ->and($new->letter_number)->not->toBe($old->letter_number)
        ->and($group->fresh()->letter_id)->toBe($new->id);

    $old->forceFill(['verification_token_hash' => hash('sha256', 'token-surat-lama')])->save();

    $this->get(route('verification.show', ['token' => 'token-surat-lama']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('result.number', $old->letter_number)
            ->where('result.status', 'digantikan'));
})->group('M4.2-3');

it('M4.2-4: a three-group series uses one parent number with a, b, c and advances once', function () {
    $world = letterWorld();
    $periods = collect(range(1, 3))->map(fn () => CompanyPeriod::factory()->create([
        'academic_year_id' => $world['year']->id,
    ]));

    $groupIds = [];

    foreach ($periods as $period) {
        $application = letterApplication($world, $period);
        letterApprove($world, $application);
        $groupIds[] = (int) IntroductionGroup::query()->where('company_period_id', $period->id)->value('id');
    }

    letterActAsHubin($world);

    $letters = app(IssueIntroductionLetter::class)->issueSeries($groupIds, 270, $world['hubin']);

    expect(array_map(fn (Letter $letter) => $letter->letter_number, $letters))->toBe([
        '421.5/0270.a/SMKN.1-CADISDIK WIL 3',
        '421.5/0270.b/SMKN.1-CADISDIK WIL 3',
        '421.5/0270.c/SMKN.1-CADISDIK WIL 3',
    ])->and(array_map(fn (Letter $letter) => $letter->sequence_no, $letters))->toBe([270, 270, 270])
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(270);
})->group('M4.2-4');

it('M4.2-5: a used number is refused without consuming it and a lower number with a new sisipan is accepted', function () {
    $world = letterWorld();
    $periods = collect(range(1, 4))->map(fn () => CompanyPeriod::factory()->create([
        'academic_year_id' => $world['year']->id,
    ]));

    $groups = [];

    foreach ($periods as $period) {
        $application = letterApplication($world, $period);
        letterApprove($world, $application);
        $groups[] = IntroductionGroup::query()
            ->where('company_period_id', $period->id)
            ->firstOrFail();
    }

    letterActAsHubin($world);

    $first = app(IssueIntroductionLetter::class)->issue($groups[0]->id, null, '', $world['hubin']);
    $fifth = app(IssueIntroductionLetter::class)->issue($groups[1]->id, 5, '', $world['hubin']);

    expect($fifth->sequence_no)->toBe(5)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(5);

    $lower = app(IssueIntroductionLetter::class)->issue($groups[2]->id, 3, 'a', $world['hubin']);

    expect($lower->sequence_no)->toBe(3)
        ->and($lower->letter_number)->toContain('0003.a')
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(5);

    $before = Letter::query()->count();

    expect(fn () => app(IssueIntroductionLetter::class)->issue($groups[3]->id, 5, '', $world['hubin']))
        ->toThrow(ValidationException::class);

    expect(Letter::query()->count())->toBe($before)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $world['year']->id)->value('last_number'))->toBe(5)
        ->and($first->letter_number)->not->toBe($fifth->letter_number);
})->group('M4.2-5');
