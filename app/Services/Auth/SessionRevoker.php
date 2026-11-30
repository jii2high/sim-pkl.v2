<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * The only place that ends sessions (BR-63, BR-66). Keeping it in one service
 * is what makes "logout here", "logout everywhere", "password changed", and
 * "account deactivated" behave the same instead of drifting per call site.
 */
final class SessionRevoker
{
    /**
     * End the current device only and invalidate its CSRF token.
     */
    public function current(Request $request): void
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * End every session of the user.
     */
    public function all(User $user): int
    {
        return $this->table()
            ->where('user_id', $user->id)
            ->delete();
    }

    /**
     * End every session of the user except the one making the request, so a
     * password change does not log the author out of their current device.
     */
    public function allExcept(User $user, ?string $sessionId): int
    {
        return $this->table()
            ->where('user_id', $user->id)
            ->when(
                filled($sessionId),
                fn ($query) => $query->where('id', '!=', $sessionId),
            )
            ->delete();
    }

    /**
     * @return Builder
     */
    private function table()
    {
        $connection = config('session.connection');

        return DB::connection(is_string($connection) ? $connection : null)
            ->table((string) config('session.table', 'sessions'));
    }
}
