<?php

namespace App\Providers;

use App\Actions\Auth\AuthenticateUser;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Fortify's default route file is replaced by routes/auth.php so every URL
     * is Indonesian and the reset-link POST can stay enumeration-safe.
     */
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::authenticateUsing(fn (Request $request): mixed => app(AuthenticateUser::class)(
            (string) $request->input(Fortify::username()),
            (string) $request->input('password'),
        ));

        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/login', [
            'status' => $request->session()->get('status'),
            'email' => $request->query('email'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/reset-password', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]));
    }

    /**
     * Configure rate limiting (TRD §7.1).
     */
    private function configureRateLimiting(): void
    {
        // Login: 5 attempts per minute per normalized email + IP.
        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower(trim((string) $request->input(Fortify::username())));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        // Set/reset password links: 3 requests per hour per email.
        RateLimiter::for('password-link', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return Limit::perHour(3)->by($email !== '' ? $email : (string) $request->ip());
        });
    }
}
