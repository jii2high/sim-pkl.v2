<?php

namespace App\Policies;

use App\Enums\Role;

/**
 * Shared seam for domain policies. Data scope (class, major, ownership) is
 * resolved here, never in the permission map (TRD §7.2).
 */
abstract class BasePolicy
{
    protected function activeRole(): ?Role
    {
        $active = session('active_role');

        return is_string($active) ? Role::tryFrom($active) : null;
    }
}
