<?php

namespace Database\Seeders\Base;

use App\Enums\Role;
use Database\Seeders\OrderedSeeder;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Seeds the six fixed roles from App\Enums\Role. Idempotent: re-running keeps
 * existing rows. Guards are pinned to the `web` guard because the app has no
 * other authentication guard for accounts.
 */
class RoleSeeder extends OrderedSeeder
{
    public int $priority = 10;

    public function run(): void
    {
        foreach (Role::cases() as $role) {
            SpatieRole::findOrCreate($role->value, 'web');
        }
    }
}
