<?php

namespace App\Actions\Account;

use App\Actions\Auth\SendActivationLink;
use App\Models\User;
use App\Services\Support\AuditLogger;

/**
 * Sends (or resends) the 24-hour activation link through the M1 action; this
 * wrapper only adds the audit row. The password broker itself is never
 * duplicated (BR-52, TRD §12).
 */
final class SendAccountInvitation
{
    public function __construct(
        private readonly SendActivationLink $sendActivationLink,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(User $user): bool
    {
        $sent = ($this->sendActivationLink)($user);

        if ($sent) {
            $this->audit->log('account.invitation.send', User::class, $user->id, null, [
                'email' => $user->email,
                'queued_at' => now()->toDateTimeString(),
            ]);
        }

        return $sent;
    }
}
