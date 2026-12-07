<?php

/*
|--------------------------------------------------------------------------
| Local seed profile
|--------------------------------------------------------------------------
|
| Which demo dataset `php artisan db:seed` builds in the local environment.
| `presentation` (the default) writes one clean PPLG story for a demo;
| `gates` writes the per-screen gate worlds used by the visual gate.
| `DatabaseSeeder` ignores this outside `local`.
|
*/

return [
    'profile' => env('SEED_PROFILE', 'presentation'),
];
