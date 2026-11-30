<?php

namespace App\Actions\Role;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Session;

/**
 * Switches the session's active role (TRD §7.2, AC-11). The caller is
 * responsible for forcing a full page reload afterwards so the previous
 * role's data never lingers in the client state.
 */
final class SwitchActiveRole
{
    /**
     * @throws AuthorizationException when the user does not hold the role
     */
    public function handle(User $user, Role $role): void
    {
        if (! $user->hasRole($role->value)) {
            throw new AuthorizationException(__('Anda tidak memiliki peran ini.'));
        }

        Session::put('active_role', $role->value);
    }
}
