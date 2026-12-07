<?php

namespace Database\Seeders\Dev;

use App\Models\AcademicYear;
use App\Models\Major;
use Database\Seeders\Concerns\CreatesKaprogAccounts;
use Database\Seeders\OrderedSeeder;

/**
 * Local-only: one Kaprog account per major plus the `kaprog@…` alias for PPLG
 * that the demo captures and docs use. Runs after the gate seeders, which
 * create the current academic year and the first accounts.
 */
class KaprogAccountSeeder extends OrderedSeeder
{
    use CreatesKaprogAccounts;

    public int $priority = 240;

    public function run(): void
    {
        $year = AcademicYear::query()->where('is_current', true)->first();

        if (! $year instanceof AcademicYear) {
            return;
        }

        foreach (Major::query()->orderBy('id')->get() as $major) {
            $this->kaprogFor($major, $year);
        }
    }
}
