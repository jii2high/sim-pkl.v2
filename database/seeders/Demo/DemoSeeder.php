<?php

namespace Database\Seeders\Demo;

use Database\Seeders\BaseSeeder;
use RuntimeException;

/**
 * Local-only presentation seeder orchestrator. Discovers Demo/*Seeder.php the
 * same way BaseSeeder does, but refuses to run outside the local environment.
 * Selected with `SEED_PROFILE=presentation` (the default in DatabaseSeeder).
 */
class DemoSeeder extends BaseSeeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder must not run in production.');
        }

        $this->call($this->discover(__DIR__, __NAMESPACE__));
    }
}
