<?php

namespace App\Providers;

use App\Events\UserDeactivated;
use App\Events\UserPasswordChanged;
use App\Events\UserPasswordReset;
use App\Listeners\AssignDefaultActiveRole;
use App\Listeners\RedirectMailToDevRecipient;
use App\Listeners\RevokeAllUserSessions;
use App\Listeners\RevokeOtherSessions;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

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
        $this->configureMail();
        $this->configureRateLimiting();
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

        // Inertia props are already JSON page data, so a resource collection
        // must arrive as a plain array (`majors.map`), not `{ data: [...] }`.
        // Paginated resource collections still get data/links/meta because the
        // paginator adds them explicitly.
        JsonResource::withoutWrapping();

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

    /**
     * Development email routing (TRD 12.2). Production must never inherit a
     * dev mailbox, so the boot fails loudly instead of silently dropping mail.
     */
    protected function configureMail(): void
    {
        if (app()->isProduction() && filled(config('mail.dev_recipient'))) {
            throw new RuntimeException(
                'MAIL_DEV_RECIPIENT harus kosong di production (TRD 12.2).',
            );
        }

        if (! app()->environment(['local', 'testing', 'staging'])) {
            return;
        }

        if (blank(config('mail.dev_recipient'))) {
            return;
        }

        Event::listen(MessageSending::class, RedirectMailToDevRecipient::class);
    }

    /**
     * Throttle for notification email jobs (TRD 12.2).
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('mail', fn (): Limit => Limit::perMinute(
            (int) config('mail.rate_limit', 60),
        ));
    }
}
