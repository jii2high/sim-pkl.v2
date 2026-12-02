<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Application;
use App\Models\File;
use App\Models\Letter;
use App\Models\User;
use App\Policies\ApplicationPolicy;
use App\Policies\FilePolicy;
use App\Policies\LetterPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(File::class, FilePolicy::class);
        Gate::policy(Application::class, ApplicationPolicy::class);
        Gate::policy(Letter::class, LetterPolicy::class);

        /*
         * Reject permissions the active role does not hold (TRD §7.2). Returning
         * null hands the decision to the Policy, which enforces data scope.
         *
         * An ability that is not in the permission map at all (for example a
         * Policy ability such as `view`) also continues to the Policy; otherwise
         * Policy-backed abilities could never be granted.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            $active = session('active_role');
            $role = is_string($active) ? Role::tryFrom($active) : null;

            if ($role === null) {
                return false;
            }

            if ($role->grants($ability)) {
                return null;
            }

            return in_array($ability, Role::abilities(), true) ? false : null;
        });
    }
}
