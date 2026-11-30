<?php

namespace App\Actions\Auth;

use App\Events\UserPasswordChanged;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Change the signed-in user's own password. The current device stays signed
 * in; every other session ends (BR-66, AC-50).
 */
final class UpdatePassword
{
    public function __invoke(User $user, string $password, ?string $currentSessionId): void
    {
        DB::transaction(function () use ($user, $password, $currentSessionId): void {
            $user->forceFill(['password' => $password])->save();

            event(new UserPasswordChanged($user, $currentSessionId));
        });
    }
}
