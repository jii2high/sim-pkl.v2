<?php

use App\Actions\Auth\SendActivationLink;
use App\Models\User;
use App\Notifications\ActivationLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Read the one-time token out of the sent notification. The database keeps
 * only the hash, so the plain token exists exactly where the user sees it.
 */
function activationTokenFor(User $user): string
{
    $token = null;

    Notification::assertSentTo(
        $user,
        ActivationLink::class,
        function (ActivationLink $notification) use (&$token): bool {
            $token = $notification->token;

            return true;
        },
    );

    expect($token)->toBeString()->not->toBe('');

    return (string) $token;
}

beforeEach(function (): void {
    Notification::fake();
});

it('AC-09: sends a 24-hour single-use set-password link to a pending account', function () {
    $user = User::factory()->pendingActivation()->create();

    expect((new SendActivationLink)($user))->toBeTrue()
        ->and(config('auth.passwords.activation.expire'))->toBe(1440);

    $token = activationTokenFor($user);

    $this->assertDatabaseHas('password_activation_tokens', ['email' => $user->email]);
    expect(DB::table('password_activation_tokens')->value('token'))->not->toBe($token);

    $this->get(route('activation.edit', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/set-password')
            ->where('valid', true)
            ->where('email', $user->email),
        );
});

it('AC-09: sets the password, activates the account, and burns the token', function () {
    $user = User::factory()->pendingActivation()->create();
    (new SendActivationLink)($user);
    $token = activationTokenFor($user);

    $this->post(route('activation.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertRedirect(route('login'));

    $user->refresh();

    expect(Hash::check('PasswordBaru123', (string) $user->password))->toBeTrue()
        ->and($user->isPendingActivation())->toBeFalse()
        ->and($user->is_active)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();

    $this->assertDatabaseMissing('password_activation_tokens', ['email' => $user->email]);
});

it('AC-09: refuses a link that was already used and offers a new one', function () {
    $user = User::factory()->pendingActivation()->create();
    (new SendActivationLink)($user);
    $token = activationTokenFor($user);

    $payload = [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ];

    $this->post(route('activation.update'), $payload)->assertRedirect(route('login'));

    $this->get(route('activation.edit', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/set-password')
            ->where('valid', false),
        );

    $this->post(route('activation.update'), $payload)
        ->assertSessionHasErrors('token');

    $this->assertGuest();
});

it('AC-09: refuses a link older than 24 hours', function () {
    $user = User::factory()->pendingActivation()->create();
    (new SendActivationLink)($user);
    $token = activationTokenFor($user);

    $this->travel(1441)->minutes();

    $this->get(route('activation.edit', ['token' => $token, 'email' => $user->email]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('valid', false));

    $this->post(route('activation.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'PasswordBaru123',
        'password_confirmation' => 'PasswordBaru123',
    ])->assertSessionHasErrors('token');

    expect($user->refresh()->isPendingActivation())->toBeTrue();
});

it('AC-09: resend answers the same for an unknown email and sends nothing', function () {
    $this->post(route('activation.resend'), ['email' => 'tidak-ada@smkn1kotabekasi.sch.id'])
        ->assertRedirect()
        ->assertSessionHas('status', __('passwords.sent'));

    Notification::assertNothingSent();
});

it('AC-09: resend issues a fresh link for a pending account', function () {
    $user = User::factory()->pendingActivation()->create();

    $this->post(route('activation.resend'), ['email' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('status', __('passwords.sent'));

    activationTokenFor($user);
});

it('AC-09: does not issue an activation link to an account that already has a password', function () {
    $user = User::factory()->create();

    expect((new SendActivationLink)($user))->toBeFalse();

    Notification::assertNothingSent();
});
