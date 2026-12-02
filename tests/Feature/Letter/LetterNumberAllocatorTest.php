<?php

use App\Models\AcademicYear;
use App\Models\CompanyPeriod;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\User;
use App\Services\Documents\LetterNumberAllocator;
use App\Services\Documents\LetterRenderer;
use App\Services\Settings\SettingsRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('M4.1-1: renders the school sisipan examples through the shared counter', function () {
    $year = AcademicYear::factory()->create();
    $allocator = app(LetterNumberAllocator::class);

    $sisipan = $allocator->next($year->id, 'pengantar', 270, 'a');
    $tugas = $allocator->next($year->id, 'tugas', 528, '1');
    $plain = $allocator->next($year->id, 'tugas', 528);

    expect($sisipan->letterNumber)->toBe('421.5/0270.a/SMKN.1-CADISDIK WIL 3')
        ->and($tugas->letterNumber)->toBe('0528.1/KPG.11.01/SMKN.1-CADISDIK WIL 3')
        ->and($plain->letterNumber)->toBe('0528/KPG.11.01/SMKN.1-CADISDIK WIL 3')
        ->and($plain->sequenceNo)->toBe(528);
})->group('M4.1-1');

it('M4.1-4: pengantar, tugas, and keterangan share one counter', function () {
    $year = AcademicYear::factory()->create();

    app(SettingsRepository::class)->put(
        'letter_number_format.keterangan',
        '510/{no:4}{sisipan}/SMKN.1-CADISDIK WIL 3',
    );

    $allocator = app(LetterNumberAllocator::class);

    expect($allocator->next($year->id, 'pengantar')->sequenceNo)->toBe(1)
        ->and($allocator->next($year->id, 'tugas')->sequenceNo)->toBe(2)
        ->and($allocator->next($year->id, 'keterangan')->sequenceNo)->toBe(3);
})->group('M4.1-4');

it('M4.1-3: a new academic year restarts at one without a unique collision', function () {
    $first = AcademicYear::factory()->create();
    $second = AcademicYear::factory()->create();
    $allocator = app(LetterNumberAllocator::class);

    $allocator->next($first->id, 'pengantar');
    $allocator->next($first->id, 'pengantar');

    $restart = $allocator->next($second->id, 'pengantar');

    expect($restart->sequenceNo)->toBe(1)
        ->and($restart->letterNumber)->toBe('421.5/0001/SMKN.1-CADISDIK WIL 3');
})->group('M4.1-3');

it('M4.1-1: rejects the keterangan placeholder without touching the counter', function () {
    $year = AcademicYear::factory()->create();
    $allocator = app(LetterNumberAllocator::class);

    expect(fn () => $allocator->next($year->id, 'keterangan'))
        ->toThrow(ValidationException::class)
        ->and(LetterNumberSequence::query()->count())->toBe(0);
})->group('M4.1-1');

it('AC-15: two sequential issuances receive different numbers and both persist', function () {
    $year = AcademicYear::factory()->create();
    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);
    $issuer = User::factory()->create();
    $allocator = app(LetterNumberAllocator::class);

    $first = $allocator->next($year->id, 'pengantar');
    $second = $allocator->next($year->id, 'pengantar');

    foreach ([$first, $second] as $number) {
        Letter::factory()->create([
            'company_period_id' => $period->id,
            'academic_year_id' => $year->id,
            'sequence_no' => $number->sequenceNo,
            'sequence_suffix' => $number->sequenceSuffix,
            'letter_number' => $number->letterNumber,
            'issued_by' => $issuer->id,
        ]);
    }

    expect($first->letterNumber)->not->toBe($second->letterNumber)
        ->and($first->sequenceNo)->toBe(1)
        ->and($second->sequenceNo)->toBe(2)
        ->and(Letter::query()->count())->toBe(2);
})->group('AC-15');

it('M4.1-2: a renderer failure rolls back the number and the letter row', function () {
    $year = AcademicYear::factory()->create();
    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);
    $issuer = User::factory()->create();
    $allocator = app(LetterNumberAllocator::class);
    $renderer = app(LetterRenderer::class);

    try {
        DB::transaction(function () use ($allocator, $renderer, $year, $period, $issuer): void {
            $number = $allocator->next($year->id, 'pengantar');

            Letter::factory()->create([
                'company_period_id' => $period->id,
                'academic_year_id' => $year->id,
                'sequence_no' => $number->sequenceNo,
                'sequence_suffix' => $number->sequenceSuffix,
                'letter_number' => $number->letterNumber,
                'issued_by' => $issuer->id,
            ]);

            $renderer->render('letters.tidak-ada', []);
        });

        $this->fail('Rendering a missing view must throw.');
    } catch (InvalidArgumentException) {
        // Expected: the renderer fails inside the issuing transaction.
    }

    expect(Letter::query()->count())->toBe(0)
        ->and(LetterNumberSequence::query()->where('academic_year_id', $year->id)->value('last_number') ?? 0)->toBe(0);
})->group('M4.1-2');
