<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function (): void {
    Notification::fake();
});

it('answers the same for a known and an unknown email', function () {
    $user = User::factory()->create();

    $known = $this->post(route('password.email'), ['email' => $user->email]);
    $unknown = $this->post(route('password.email'), ['email' => 'tidak-ada@smkn1kotabekasi.sch.id']);

    $known->assertRedirect()->assertSessionHas('status', __('passwords.sent'));
    $unknown->assertRedirect()->assertSessionHas('status', __('passwords.sent'));

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

it('resets the password and burns the token', function () {
    $user = User::factory()->create();
    $token = Password::broker('users')->createToken($user);

    $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
        ->assertOk();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('PasswordBaru123', (string) $user->refresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertSessionHasErrors('email');
});

it('refuses a reset token older than 30 minutes', function () {
    $user = User::factory()->create();
    $token = Password::broker('users')->createToken($user);

    $this->travel(31)->minutes();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertSessionHasErrors('email');
});

it('enforces the password policy on reset', function () {
    $user = User::factory()->create();
    $token = Password::broker('users')->createToken($user);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'pendek',
        'password_confirmation' => 'pendek',
    ])->assertSessionHasErrors('password');
});

it('does not write the reset link to the log outside local with the log mailer', function () {
    config(['mail.default' => 'log']);

    $user = User::factory()->create();
    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertNothingSent();
    expect(DB::table('password_reset_tokens')->count())->toBe(0);
});
