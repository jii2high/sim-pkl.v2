<?php

namespace Database\Seeders;

use Database\Seeders\Demo\DemoSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * BaseSeeder is production-safe. Locally it then runs one demo profile,
     * chosen by `SEED_PROFILE`: `presentation` (default, one clean PPLG story)
     * or `gates` (the per-screen gate worlds for the visual gate).
     */
    public function run(): void
    {
        $this->call(BaseSeeder::class);

        if (! app()->environment('local')) {
            return;
        }

        $profile = (string) config('seeding.profile', 'presentation');

        $this->call($profile === 'gates' ? DevSeeder::class : DemoSeeder::class);
    }
}
