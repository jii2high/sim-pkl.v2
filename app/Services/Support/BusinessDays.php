<?php

namespace App\Services\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Business-day arithmetic for deadlines (BR-80 `stuck_days`, visit validity).
 * Monday–Friday only; national holidays are explicitly out of scope (PRD §1).
 * Every boundary is computed in Asia/Jakarta (TRD §6.1).
 */
final class BusinessDays
{
    private const TIMEZONE = 'Asia/Jakarta';

    public function isBusinessDay(CarbonInterface|DateTimeInterface|string $date): bool
    {
        return ! $this->normalize($date)->isWeekend();
    }

    /**
     * The date `$days` business days after `$date`. Day zero returns the same
     * date; negative values move backwards. Time of day is preserved.
     */
    public function addBusinessDays(
        CarbonInterface|DateTimeInterface|string $date,
        int $days,
    ): CarbonImmutable {
        $cursor = $this->normalize($date);

        if ($days === 0) {
            return $cursor;
        }

        $step = $days > 0 ? 1 : -1;
        $remaining = abs($days);

        // Whole weeks move five weekdays at a time; only the remainder needs a
        // day-by-day walk, so a multi-year span stays cheap.
        $weeks = intdiv($remaining, 5);

        if ($weeks > 0) {
            $cursor = $cursor->addDays($weeks * 7 * $step);
            $remaining -= $weeks * 5;
        }

        while ($remaining > 0) {
            $cursor = $cursor->addDays($step);

            if (! $cursor->isWeekend()) {
                $remaining--;
            }
        }

        return $cursor;
    }

    /**
     * Business days in the half-open interval ($from, $to], negative when
     * `$to` is before `$from`. Weekends inside the interval are skipped.
     */
    public function diffInBusinessDays(
        CarbonInterface|DateTimeInterface|string $from,
        CarbonInterface|DateTimeInterface|string $to,
    ): int {
        $start = $this->normalize($from)->startOfDay();
        $end = $this->normalize($to)->startOfDay();

        $sign = $start->lessThanOrEqualTo($end) ? 1 : -1;

        if ($sign < 0) {
            [$start, $end] = [$end, $start];
        }

        $days = (int) $start->diffInDays($end);
        $weeks = intdiv($days, 7);
        $total = $weeks * 5;
        $remainder = $days - ($weeks * 7);
        $cursor = $start->addDays($weeks * 7);

        for ($i = 1; $i <= $remainder; $i++) {
            if (! $cursor->addDays($i)->isWeekend()) {
                $total++;
            }
        }

        return $total * $sign;
    }

    private function normalize(CarbonInterface|DateTimeInterface|string $date): CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date->setTimezone(self::TIMEZONE);
        }

        return CarbonImmutable::parse($date, self::TIMEZONE)->setTimezone(self::TIMEZONE);
    }
}
