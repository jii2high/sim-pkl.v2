<?php

namespace App\Listeners;

use App\Events\UserDeactivated;
use App\Events\UserPasswordReset;
use App\Services\Auth\SessionRevoker;

/**
 * Deactivation and email password reset end every session of the account
 * (BR-66, AC-50).
 */
final class RevokeAllUserSessions
{
    public function __construct(private SessionRevoker $revoker) {}

    public function handle(UserDeactivated|UserPasswordReset $event): void
    {
        $this->revoker->all($event->user);
    }
}
