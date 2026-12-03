<?php

namespace Database\Seeders\Dev;

use Database\Seeders\OrderedSeeder;

/**
 * Local-only data for the M8.4 export/audit gate. The application, letter,
 * report, and grade chains already write audit rows and populate several
 * academic years, so they are enough for the Laporan tabs.
 */
class ExportAuditGateSeeder extends OrderedSeeder
{
    public int $priority = 239;

    public function run(): void
    {
        $this->call(MonitoringGateSeeder::class);
    }
}
