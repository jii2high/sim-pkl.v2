<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Auth\UpdatePassword;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Profile screen (DESIGN -> Profil): personal data, password change, and the
 * "logout everywhere" action. Email is school-issued and read-only.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/profile', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'activeRole' => $request->session()->get('active_role'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        $request->user()?->update($data);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Data diri berhasil disimpan.',
        ]);

        return to_route('profile.edit');
    }

    public function updatePassword(Request $request, UpdatePassword $updatePassword): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $updatePassword($user, $data['password'], $request->session()->getId());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Password berhasil diubah. Perangkat lain sudah dikeluarkan.',
        ]);

        return back();
    }
}
