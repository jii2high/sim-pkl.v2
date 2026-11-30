<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\File;
use App\Models\User;

class FilePolicy extends BasePolicy
{
    public function view(User $actor, File $file): bool
    {
        if ($file->uploaded_by === $actor->id) {
            return true;
        }

        return $this->activeRole() === Role::Hubin;
    }
}
