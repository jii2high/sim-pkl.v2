<?php

namespace App\Listeners;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * A session must always know its active role (BR-52). Single-role accounts get
 * it immediately; multi-role accounts get the first role they own in enum
 * order and can switch from the sidebar (AC-11).
 */
final class AssignDefaultActiveRole
{
    public function handle(Login $event): void
    {
        if (! $event->user instanceof User || ! app()->bound('session')) {
            return;
        }

        if (session()->has('active_role')) {
            return;
        }

        $owned = $event->user->getRoleNames()->all();

        foreach (Role::cases() as $role) {
            if (in_array($role->value, $owned, true)) {
                session(['active_role' => $role->value]);

                return;
            }
        }
    }
}
