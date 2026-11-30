<?php

namespace App\Actions\Auth;

use App\Models\User;
use App\Notifications\ActivationLink;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Creates a 24-hour set-password token for an account without a password and
 * emails the link (BR-52). Only pending accounts receive one: once a password
 * exists the account must use the normal forgot-password flow.
 */
final class SendActivationLink
{
    public function __invoke(User $user): bool
    {
        if (! $user->isPendingActivation() || ! $user->is_active) {
            return false;
        }

        $token = Password::broker('activation')->createToken($user);

        // TRD §17.6: tokens and links never reach logs outside local. If the
        // mailer would write the message to the log, skip it rather than leak.
        if (! app()->isLocal() && config('mail.default') === 'log') {
            Log::warning('Activation email skipped: the log mailer is disabled outside local.');

            return false;
        }

        $user->notify(
            (new ActivationLink($token))->onQueue('critical'),
        );

        return true;
    }

    /**
     * Neutral resend entry point for the expired/used link page. Unknown or
     * already-active accounts are silently ignored so the response cannot be
     * used to probe accounts (BR-50).
     */
    public function resendFor(string $email): bool
    {
        $user = User::query()
            ->where('email_normalized', Str::lower(trim($email)))
            ->first();

        if (! $user instanceof User || ! $user->hasSchoolDomain()) {
            return false;
        }

        return $this($user);
    }
}
