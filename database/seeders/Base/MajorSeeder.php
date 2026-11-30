<?php

namespace Database\Seeders\Base;

use App\Models\Major;
use App\Support\MajorAlias;
use Database\Seeders\OrderedSeeder;

/**
 * The eight official majors (PRD §1.1, BR-99). Idempotent by code so re-running
 * keeps the rows; Hubin edits are managed through Master Data, not here.
 */
class MajorSeeder extends OrderedSeeder
{
    public int $priority = 40;

    public function run(): void
    {
        foreach (MajorAlias::OFFICIAL as $code => $name) {
            Major::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_active' => true],
            );
        }
    }
}
