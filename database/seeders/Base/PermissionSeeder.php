<?php

namespace Database\Seeders\Base;

use App\Enums\Role;
use Database\Seeders\OrderedSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * Syncs config/permissions.php into Spatie. Idempotent: permissions are
 * created when missing and each role's set is replaced to match the map.
 */
class PermissionSeeder extends OrderedSeeder
{
    public int $priority = 20;

    public function run(): void
    {
        foreach (Role::abilities() as $ability) {
            Permission::findOrCreate($ability, 'web');
        }

        foreach (Role::cases() as $role) {
            SpatieRole::findOrCreate($role->value, 'web')
                ->syncPermissions($role->permissions());
        }
    }
}
