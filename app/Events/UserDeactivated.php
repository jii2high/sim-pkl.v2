<?php

namespace App\Events;

use App\Models\User;

/**
 * The user's account was deactivated (the Action itself belongs to task 2.2).
 * Every session must end immediately (BR-66, AC-50).
 */
final class UserDeactivated
{
    public function __construct(public User $user) {}
}
