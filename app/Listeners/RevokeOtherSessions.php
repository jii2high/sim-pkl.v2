<?php

namespace App\Listeners;

use App\Events\UserPasswordChanged;
use App\Services\Auth\SessionRevoker;

/**
 * A password change ends every other session but keeps the current device
 * signed in (BR-66, AC-50).
 */
final class RevokeOtherSessions
{
    public function __construct(private SessionRevoker $revoker) {}

    public function handle(UserPasswordChanged $event): void
    {
        $this->revoker->allExcept($event->user, $event->keepSessionId);
    }
}
