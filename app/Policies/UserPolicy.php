<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class UserPolicy extends BasePolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->is($target) || $this->activeRole() === Role::Hubin;
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->is($target) || $this->activeRole() === Role::Hubin;
    }
}
