<?php

namespace App\Actions\Account;

use App\Events\UserDeactivated;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Deactivates or reactivates an account and audits the flip (BR-66, M2.2-2).
 * Deactivation fires the event whose listener ends every session, so a logged
 * in student is thrown out on the next request instead of finishing the day.
 */
final class DeactivateUser
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(User $user, bool $active): User
    {
        return DB::transaction(function () use ($user, $active): User {
            $old = ['is_active' => $user->is_active];

            $user->forceFill(['is_active' => $active])->save();

            $this->audit->log(
                $active ? 'account.user.activate' : 'account.user.deactivate',
                User::class,
                $user->id,
                $old,
                ['is_active' => $active],
            );

            if (! $active) {
                event(new UserDeactivated($user));
            }

            return $user;
        });
    }
}
