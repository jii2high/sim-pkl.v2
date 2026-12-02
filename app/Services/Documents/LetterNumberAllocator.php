<?php

namespace App\Services\Documents;

use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Services\Settings\SettingsRepository;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * The only place a letter number is taken (TRD §9.2, AC-15). Every call must
 * run inside the issuing action's transaction: the counter row is locked with
 * `SELECT ... FOR UPDATE`, so a rolled-back PDF leaves no gap (M4.1-2) and two
 * issuers never receive the same number.
 *
 * One counter is shared by every letter kind per academic year, matching the
 * school's paper agenda (Milestone §1.2). The rendered `letter_number` is what
 * uniqueness is checked against, so `0528` and `0528.1` can coexist.
 */
final class LetterNumberAllocator
{
    public function __construct(
        private readonly LetterNumberFormatter $formatter,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @throws ValidationException
     */
    public function next(
        int $academicYearId,
        string $numberKind,
        ?int $number = null,
        string $suffix = '',
    ): LetterNumber {
        $format = $this->formatFor($numberKind);
        $sequence = $this->lockSequence($academicYearId);
        $sequenceNo = $number ?? $sequence->last_number + 1;

        $letterNumber = $this->render($format, $sequenceNo, $suffix);
        $this->assertUnused($academicYearId, $letterNumber);
        $this->advance($sequence, $sequenceNo);

        return new LetterNumber($sequenceNo, trim($suffix), $letterNumber);
    }

    /**
     * One parent number with several sisipan; the counter advances once
     * (M4.2-4).
     *
     * @param  list<string>  $suffixes
     * @return list<LetterNumber>
     *
     * @throws ValidationException
     */
    public function series(
        int $academicYearId,
        string $numberKind,
        ?int $number,
        array $suffixes,
    ): array {
        if ($suffixes === []) {
            throw new InvalidArgumentException('Rangkaian surat membutuhkan minimal satu sisipan.');
        }

        $format = $this->formatFor($numberKind);
        $sequence = $this->lockSequence($academicYearId);
        $sequenceNo = $number ?? $sequence->last_number + 1;

        $numbers = [];
        $seen = [];

        foreach ($suffixes as $suffix) {
            $letterNumber = $this->render($format, $sequenceNo, $suffix);

            if (isset($seen[$letterNumber])) {
                throw ValidationException::withMessages([
                    'suffix' => 'Sisipan rangkaian tidak boleh berulang.',
                ]);
            }

            $seen[$letterNumber] = true;
            $this->assertUnused($academicYearId, $letterNumber);
            $numbers[] = new LetterNumber($sequenceNo, trim($suffix), $letterNumber);
        }

        $this->advance($sequence, $sequenceNo);

        return $numbers;
    }

    /**
     * @throws ValidationException
     */
    public function assertUnused(int $academicYearId, string $letterNumber): void
    {
        $used = Letter::query()
            ->where('academic_year_id', $academicYearId)
            ->where('letter_number', $letterNumber)
            ->exists();

        if ($used) {
            throw ValidationException::withMessages([
                'number' => "Nomor surat {$letterNumber} sudah dipakai pada tahun ajaran ini.",
            ]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function formatFor(string $numberKind): string
    {
        $format = $this->settings->get('letter_number_format.'.$numberKind);

        if (! is_string($format) || trim($format) === '') {
            throw ValidationException::withMessages([
                'number_kind' => 'Format nomor surat belum diatur di Pengaturan.',
            ]);
        }

        $errors = $this->formatter->validate($format);

        if ($errors !== []) {
            throw ValidationException::withMessages(['number_kind' => $errors[0]]);
        }

        // OQ-4: the school has not supplied a real keterangan format yet.
        if (str_contains($format, 'BELUM-DIISI')) {
            throw ValidationException::withMessages([
                'number_kind' => 'Format nomor surat keterangan belum diisi. Isi format aslinya di Pengaturan sebelum menerbitkan.',
            ]);
        }

        return $format;
    }

    /**
     * @throws ValidationException
     */
    private function render(string $format, int $sequenceNo, string $suffix): string
    {
        if ($sequenceNo < 1) {
            throw ValidationException::withMessages([
                'number' => 'Nomor surat minimal 1.',
            ]);
        }

        return $this->formatter->render($format, $sequenceNo, $suffix);
    }

    /**
     * Serialize every issuer on the year's counter row. The lock is taken
     * directly (`SELECT ... FOR UPDATE`) so two issuers queue instead of both
     * attempting an upgrade from `INSERT IGNORE`'s shared duplicate lock, which
     * deadlocks under load. The row is created only when missing; a duplicate
     * insert means another transaction won the race, and the locking read below
     * sees its committed counter.
     */
    private function lockSequence(int $academicYearId): LetterNumberSequence
    {
        $query = LetterNumberSequence::query()->where('academic_year_id', $academicYearId);

        if ($query->exists()) {
            return $query->lockForUpdate()->firstOrFail();
        }

        try {
            LetterNumberSequence::create([
                'academic_year_id' => $academicYearId,
                'last_number' => 0,
            ]);
        } catch (QueryException $exception) {
            if ($exception->getCode() !== '23000') {
                throw $exception;
            }
        }

        return LetterNumberSequence::query()
            ->where('academic_year_id', $academicYearId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * The counter only moves forward (Milestone §1.2 rule 5), so an explicit
     * backward number with a fresh sisipan is allowed.
     */
    private function advance(LetterNumberSequence $sequence, int $sequenceNo): void
    {
        if ($sequenceNo <= $sequence->last_number) {
            return;
        }

        $sequence->forceFill(['last_number' => $sequenceNo])->save();
    }
}
