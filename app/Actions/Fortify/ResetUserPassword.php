<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Events\UserPasswordReset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password. Every session of the
     * account ends, including any device still holding the old password
     * (BR-66, AC-50).
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            $user->forceFill([
                'password' => $input['password'],
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            event(new UserPasswordReset($user));
        });
    }
}
