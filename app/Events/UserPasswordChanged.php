<?php

namespace App\Events;

use App\Models\User;

/**
 * The user's password changed from their own profile. Sessions other than the
 * current one must end (BR-66).
 */
final class UserPasswordChanged
{
    public function __construct(
        public User $user,
        public ?string $keepSessionId = null,
    ) {}
}
