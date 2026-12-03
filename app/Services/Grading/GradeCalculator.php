<?php

namespace App\Services\Grading;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use InvalidArgumentException;

/**
 * TRD §9.6: final grades use decimal arithmetic, never floats. A component is
 * the mean of its item scores; the final score is the weighted mean of the
 * components, rounded HALF_UP to two decimals. Time allocation, attendance,
 * and notes never enter this class (BR-96, BR-97).
 */
final class GradeCalculator
{
    private const AVERAGE_SCALE = 10;

    /**
     * @param  list<int|float|string>  $scores
     */
    public function componentAverage(array $scores): BigDecimal
    {
        if ($scores === []) {
            throw new InvalidArgumentException('Rata-rata komponen membutuhkan minimal satu nilai.');
        }

        $sum = BigDecimal::zero();

        foreach ($scores as $score) {
            $sum = $sum->plus($this->decimal($score));
        }

        return $sum->dividedBy(count($scores), self::AVERAGE_SCALE, RoundingMode::HalfUp);
    }

    /**
     * @param  list<array{score: int|float|string, weight: int|float|string}>  $components
     */
    public function finalScore(array $components): string
    {
        if ($components === []) {
            throw new InvalidArgumentException('Nilai akhir membutuhkan minimal satu komponen.');
        }

        $total = BigDecimal::zero();

        foreach ($components as $component) {
            $total = $total->plus(
                $this->decimal($component['score'])
                    ->multipliedBy($this->decimal($component['weight'])),
            );
        }

        return $total->dividedByExact(100)
            ->toScale(2, RoundingMode::HalfUp)
            ->__toString();
    }

    public function passes(?string $passingScore, string $final): ?bool
    {
        if ($passingScore === null || trim($passingScore) === '') {
            return null;
        }

        return BigDecimal::of($final)->isGreaterThanOrEqualTo(
            BigDecimal::of($passingScore),
        );
    }

    private function decimal(int|float|string $value): BigDecimal
    {
        if (is_float($value)) {
            return BigDecimal::of(number_format($value, 10, '.', ''));
        }

        return BigDecimal::of((string) $value);
    }
}
