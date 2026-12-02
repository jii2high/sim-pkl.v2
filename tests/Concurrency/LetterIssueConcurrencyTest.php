<?php

use App\Models\AcademicYear;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Models\User;
use App\Services\Documents\LetterNumberAllocator;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;

/**
 * Declared outside the Pest test so the child process can unserialize it. It
 * mirrors the issuing transaction: take a number, write the letter, commit.
 */
function concurrentIssueLetter(
    int $yearId,
    int $periodId,
    int $pdfFileId,
    int $signatureFileId,
    int $issuerId,
): Closure {
    return function () use ($yearId, $periodId, $pdfFileId, $signatureFileId, $issuerId): string {
        DB::transaction(function () use ($yearId, $periodId, $pdfFileId, $signatureFileId, $issuerId): void {
            $number = app(LetterNumberAllocator::class)->next($yearId, 'pengantar');

            Letter::create([
                'letter_type' => 'pengantar',
                'number_kind' => 'pengantar',
                'academic_year_id' => $yearId,
                'company_period_id' => $periodId,
                'supervisor_user_id' => null,
                'sequence_no' => $number->sequenceNo,
                'sequence_suffix' => $number->sequenceSuffix,
                'letter_number' => $number->letterNumber,
                'verification_token_hash' => hash('sha256', uniqid('', true)),
                'status' => 'berlaku',
                'pdf_file_id' => $pdfFileId,
                'principal_signature_file_id' => $signatureFileId,
                'issued_at' => now(),
                'issued_by' => $issuerId,
            ]);
        });

        return 'ok';
    };
}

it('AC-15: two concurrent issuances receive consecutive numbers without duplicates', function () {
    $year = AcademicYear::factory()->create();
    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);
    $issuer = User::factory()->create();

    $leftFile = File::factory()->create();
    $rightFile = File::factory()->create();

    $results = Concurrency::run([
        concurrentIssueLetter($year->id, $period->id, $leftFile->id, $rightFile->id, $issuer->id),
        concurrentIssueLetter($year->id, $period->id, $rightFile->id, $leftFile->id, $issuer->id),
    ]);

    $counts = array_count_values($results);
    ksort($counts);

    $letters = Letter::query()->orderBy('sequence_no')->get();

    expect($counts)->toBe(['ok' => 2])
        ->and($letters)->toHaveCount(2)
        ->and($letters->pluck('sequence_no')->all())->toBe([1, 2])
        ->and($letters->pluck('letter_number')->unique())->toHaveCount(2)
        ->and(LetterNumberSequence::query()->value('last_number'))->toBe(2);
})->group('concurrency')->group('AC-15');
