<?php

namespace App\Services\Assessment;

use App\Models\AssessmentForm;
use Illuminate\Validation\ValidationException;

/**
 * BR-45, BR-96: turn the posted item scores into stored rows. Every scored item
 * of the form is required, values are 0–100, and `time_allocation` is kept only
 * when the form enables it. Shared by the industry and defense submissions.
 */
final class ScoreRows
{
    /**
     * @param  list<array{item_id: int, score: int|float|string, time_allocation?: int|float|string|null}>  $scores
     * @return list<array{item_id: int, score: string, time_allocation: string|null}>
     */
    public function resolve(AssessmentForm $form, array $scores): array
    {
        $provided = [];

        foreach ($scores as $row) {
            $provided[(int) $row['item_id']] = $row;
        }

        $rows = [];

        foreach ($form->items()->get() as $item) {
            $row = $provided[$item->id] ?? null;

            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'scores' => 'Semua butir wajib dinilai sebelum dikirim.',
                ]);
            }

            $score = $row['score'];

            if (! is_numeric($score) || (float) $score < 0 || (float) $score > 100) {
                throw ValidationException::withMessages([
                    'scores' => 'Nilai tiap butir harus berada pada rentang 0 sampai 100.',
                ]);
            }

            $time = $row['time_allocation'] ?? null;

            if (! $form->uses_time_allocation || $time === null || $time === '') {
                $time = null;
            } elseif (! is_numeric($time) || (float) $time < 0) {
                throw ValidationException::withMessages([
                    'scores' => 'Alokasi waktu tidak boleh negatif.',
                ]);
            }

            $rows[] = [
                'item_id' => $item->id,
                'score' => (string) $score,
                'time_allocation' => $time === null ? null : (string) $time,
            ];
        }

        if (count($provided) !== count($rows)) {
            throw ValidationException::withMessages([
                'scores' => 'Terdapat butir yang bukan milik formulir ini.',
            ]);
        }

        return $rows;
    }
}
