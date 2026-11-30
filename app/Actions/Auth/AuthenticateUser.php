<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Single authentication seam (BR-52, AC-10).
 *
 * Every failure path — unknown email, wrong domain, inactive account, wrong
 * password — runs exactly one `Hash::check` against a real bcrypt hash and
 * returns null, so neither the message nor the response time distinguishes
 * the cases. `Fortify::authenticateUsing()` delegates here.
 */
final class AuthenticateUser
{
    /**
     * Valid bcrypt hash of an unguessable throwaway password. Used only to keep
     * the hashing cost identical when no real hash is available.
     */
    private const DUMMY_HASH = '$2y$12$kdqThUXqP58ixIPuael4U.GhdoS1uiUYfuOVNOvMlzMqQOOKqkkgW';

    public function __invoke(string $email, string $password): ?User
    {
        $normalized = Str::lower(trim($email));

        $user = User::query()
            ->where('email_normalized', $normalized)
            ->first();

        $hash = filled($user?->password) ? (string) $user->password : self::DUMMY_HASH;

        $matches = Hash::check($password, $hash);

        if (! $user instanceof User) {
            return null;
        }

        if (! $user->is_active || ! $user->hasSchoolDomain() || $user->isPendingActivation()) {
            return null;
        }

        return $matches ? $user : null;
    }
}
