<?php

namespace App\Providers;

use App\Events\UserDeactivated;
use App\Events\UserPasswordChanged;
use App\Events\UserPasswordReset;
use App\Listeners\AssignDefaultActiveRole;
use App\Listeners\RevokeAllUserSessions;
use App\Listeners\RevokeOtherSessions;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureEvents();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::shouldBeStrict(! app()->isProduction());

        // BR-52: minimum 10 characters with upper case, lower case, and a
        // number. Breach checks are intentionally not used.
        Password::defaults(fn (): Password => Password::min(10)
            ->letters()
            ->mixedCase()
            ->numbers());
    }

    /**
     * Auth events that end sessions live in one place so the rule cannot drift
     * between login, password change, and deactivation (BR-66).
     */
    protected function configureEvents(): void
    {
        Event::listen(Login::class, AssignDefaultActiveRole::class);
        Event::listen(UserPasswordChanged::class, RevokeOtherSessions::class);
        Event::listen(UserPasswordReset::class, RevokeAllUserSessions::class);
        Event::listen(UserDeactivated::class, RevokeAllUserSessions::class);
    }
}
