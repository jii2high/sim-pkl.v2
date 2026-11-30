<?php

namespace Database\Seeders;

use RuntimeException;

/**
 * Local-only seeder orchestrator. Discovers Dev/*Seeder.php files the same way
 * BaseSeeder does, but refuses to run outside the local environment.
 */
class DevSeeder extends BaseSeeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DevSeeder must not run in production.');
        }

        $this->call($this->discover(__DIR__.'/Dev', __NAMESPACE__.'\\Dev'));
    }
}
