<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Role\SwitchActiveRole;
use App\Enums\Role;
use App\Http\Requests\Auth\SwitchActiveRoleRequest;
use App\Models\User;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class SwitchActiveRoleController
{
    public function __invoke(SwitchActiveRoleRequest $request, SwitchActiveRole $action): Response
    {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user, Role::from((string) $request->validated('role')));

        // Inertia::location() forces a full page load, discarding the previous
        // role's client state (AC-11); plain requests get a normal redirect.
        return Inertia::location((string) url()->previous(route('dashboard')));
    }
}
