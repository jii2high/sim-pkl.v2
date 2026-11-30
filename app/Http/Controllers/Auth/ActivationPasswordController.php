<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SendActivationLink;
use App\Events\UserPasswordReset;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Set-password page for accounts created or imported without a password
 * (BR-52). Tokens come from the 24-hour `activation` broker and are deleted on
 * first successful use, so a used or expired link cannot be replayed (AC-09).
 */
class ActivationPasswordController extends Controller
{
    public function edit(Request $request, string $token): Response
    {
        $email = Str::lower(trim((string) $request->query('email', '')));

        $user = $email === '' ? null : User::query()
            ->where('email_normalized', $email)
            ->first();

        $valid = $user instanceof User
            && $user->isPendingActivation()
            && Password::broker('activation')->tokenExists($user, $token);

        return Inertia::render('auth/set-password', [
            'token' => $token,
            'email' => $email,
            'valid' => $valid,
            'passwordRules' => PasswordRule::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', PasswordRule::defaults(), 'confirmed'],
        ]);

        $email = Str::lower(trim((string) $data['email']));

        $status = Password::broker('activation')->reset(
            [
                'email' => $email,
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill([
                        'password' => $password,
                        'is_active' => true,
                        'email_verified_at' => $user->email_verified_at ?? now(),
                    ])->save();

                    event(new UserPasswordReset($user));
                });
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['token' => __('passwords.token')]);
        }

        return redirect()
            ->route('login')
            ->with('status', __('passwords.reset'));
    }

    /**
     * Neutral resend used by the "link expired" state of the set-password page.
     */
    public function resend(Request $request, SendActivationLink $sendActivationLink): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $sendActivationLink->resendFor((string) $request->input('email'));

        return back()->with('status', __('passwords.sent'));
    }
}
