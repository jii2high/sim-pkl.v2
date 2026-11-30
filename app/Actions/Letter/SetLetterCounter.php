<?php

namespace App\Actions\Letter;

use App\Models\AcademicYear;
use App\Models\Letter;
use App\Models\LetterNumberSequence;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aligns the shared letter counter with the school's paper agenda (BR-15,
 * BR-80). The counter may only move forward: never below itself and never
 * below the highest sequence number already issued in the active academic
 * year.
 *
 * A rejection must survive the request, so its check runs in one transaction
 * and the rejected attempt is audited in a separate transaction before the
 * ValidationException is thrown. An accepted advance is audited in the same
 * transaction as the counter update.
 */
final class SetLetterCounter
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(int $next, ?string $reason = null): LetterNumberSequence
    {
        $result = DB::transaction(function () use ($next, $reason): array {
            $year = AcademicYear::query()->where('is_current', true)->first();

            if (! $year instanceof AcademicYear) {
                return ['error' => 'Tahun ajaran berjalan belum ditetapkan.'];
            }

            $sequence = LetterNumberSequence::query()
                ->where('academic_year_id', $year->id)
                ->lockForUpdate()
                ->first();

            if (! $sequence instanceof LetterNumberSequence) {
                $sequence = LetterNumberSequence::create([
                    'academic_year_id' => $year->id,
                    'last_number' => 0,
                ]);
            }

            $lastUsed = (int) Letter::query()
                ->where('academic_year_id', $year->id)
                ->max('sequence_no');

            if ($next <= $sequence->last_number) {
                return [
                    'error' => 'Nomor berikutnya harus lebih besar dari penghitung saat ini ('.$sequence->last_number.').',
                    'sequence' => $sequence,
                ];
            }

            if ($next < $lastUsed) {
                return [
                    'error' => 'Nomor berikutnya tidak boleh di bawah nomor induk terakhir yang sudah dipakai ('.$lastUsed.').',
                    'sequence' => $sequence,
                ];
            }

            $old = $sequence->last_number;
            $sequence->forceFill(['last_number' => $next])->save();

            $this->audit->log(
                action: 'letter_counter.advance',
                subjectType: LetterNumberSequence::class,
                subjectId: $sequence->id,
                old: ['last_number' => $old],
                new: ['last_number' => $next],
                reason: $reason,
            );

            return ['sequence' => $sequence];
        });

        if (isset($result['error'])) {
            /** @var LetterNumberSequence|null $sequence */
            $sequence = $result['sequence'] ?? null;

            DB::transaction(function () use ($sequence, $next, $reason, $result): void {
                $this->audit->log(
                    action: 'letter_counter.reject',
                    subjectType: LetterNumberSequence::class,
                    subjectId: $sequence?->id,
                    old: ['last_number' => $sequence?->last_number],
                    new: ['requested' => $next],
                    reason: $reason ?? $result['error'],
                );
            });

            throw ValidationException::withMessages(['next_number' => $result['error']]);
        }

        return $result['sequence'];
    }
}
