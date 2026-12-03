<?php

namespace Database\Seeders\Dev;

use Database\Seeders\OrderedSeeder;

/**
 * Local-only data for the M8.3 monitoring gate. The full application, report,
 * grade, and reminder chains already place students at every stage and produce
 * released grades, documents, and stuck rows, so this seeder only pulls that
 * world in.
 */
class MonitoringGateSeeder extends OrderedSeeder
{
    public int $priority = 238;

    public function run(): void
    {
        $this->call(ReminderGateSeeder::class);
    }
}
