<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Forgot-password link request. Always answers with the same neutral status so
 * the form cannot be used to discover whether an account exists (BR-50).
 */
class PasswordResetLinkController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('auth/forgot-password', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $email = Str::lower(trim((string) $request->input('email')));

        $user = User::query()
            ->where('email_normalized', $email)
            ->first();

        if ($user instanceof User
            && $user->is_active
            && $user->hasSchoolDomain()
            && ! $user->isPendingActivation()
            && ! $this->mailWouldLogSecrets()) {
            Password::broker('users')->sendResetLink(['email' => $user->email]);
        }

        return back()->with('status', __('passwords.sent'));
    }

    private function mailWouldLogSecrets(): bool
    {
        if (app()->isLocal() || config('mail.default') !== 'log') {
            return false;
        }

        Log::warning('Password reset email skipped: the log mailer is disabled outside local.');

        return true;
    }
}
