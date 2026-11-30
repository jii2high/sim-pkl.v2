<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * BaseSeeder is production-safe; DevSeeder adds local-only demo data.
     */
    public function run(): void
    {
        $this->call(BaseSeeder::class);

        if (app()->environment('local')) {
            $this->call(DevSeeder::class);
        }
    }
}
