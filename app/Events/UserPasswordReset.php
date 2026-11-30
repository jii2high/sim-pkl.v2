<?php

namespace App\Events;

use App\Models\User;

/**
 * The user's password was reset through an email link; every session ends
 * (BR-66).
 */
final class UserPasswordReset
{
    public function __construct(public User $user) {}
}
