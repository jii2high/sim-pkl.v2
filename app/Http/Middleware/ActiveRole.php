<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Re-validates the role stored in the session against `model_has_roles` on
 * every request (BR-66, AC-11). A revoked role is rejected immediately, without
 * waiting for the user to log in again.
 */
class ActiveRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $active = $request->session()->get('active_role');
        $role = is_string($active) ? Role::tryFrom($active) : null;

        if ($role === null || ! $user->hasRole($role->value)) {
            abort(403);
        }

        return $next($request);
    }
}
