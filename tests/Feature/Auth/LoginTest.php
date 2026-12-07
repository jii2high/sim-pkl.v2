<?php

use App\Actions\Auth\AuthenticateUser;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('AC-10: returns one identical failure for unknown, wrong-password, wrong-domain, and inactive accounts', function () {
    $active = User::factory()->create();
    $inactive = User::factory()->inactive()->create();

    $attempts = [
        ['email' => 'tidak-ada@smkn1kotabekasi.sch.id', 'password' => 'password'],
        ['email' => $active->email, 'password' => 'password-yang-salah'],
        ['email' => 'orang-luar@example.com', 'password' => 'password'],
        ['email' => $inactive->email, 'password' => 'password'],
    ];

    $messages = [];

    foreach ($attempts as $attempt) {
        $this->post(route('login.store'), $attempt)
            ->assertSessionHasErrors('email');

        $messages[] = session('errors')->first('email');
        $this->assertGuest();
    }

    expect(array_unique($messages))->toHaveCount(1)
        ->and($messages[0])->toBe(__('auth.failed'));
})->group('AC-10');

it('AC-10: runs exactly one hash check even when the email is unknown', function () {
    Hash::spy();

    $result = app(AuthenticateUser::class)('tidak-ada@smkn1kotabekasi.sch.id', 'rahasia');

    expect($result)->toBeNull();
    // One bcrypt check against the dummy hash keeps the response time equal to
    // a real wrong-password attempt (BR-52, AC-10).
    Hash::shouldHaveReceived('check')
        ->once()
        ->withArgs(fn (string $password, string $hash): bool => $password === 'rahasia' && $hash !== '');
})->group('AC-10');

it('AC-10: signs in an active school account and redirects to beranda', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect('/beranda');

    $this->assertAuthenticatedAs($user);
    expect(session('active_role'))->toBe(Role::Hubin->value);
})->group('AC-10');

it('sends an authenticated visitor away from the login page to beranda', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    $this->actingAs($user)
        ->get(route('login'))
        ->assertRedirect('/beranda');
});

it('AC-10: rejects a pending-activation account until a password is set', function () {
    $user = User::factory()->pendingActivation()->create();
    $user->assignRole(Role::Hubin->value);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
})->group('AC-10');

it('AC-10: is rate limited after five attempts for the same email and IP', function () {
    $user = User::factory()->create();

    for ($i = 0; $i < 5; $i++) {
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);
    }

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertTooManyRequests();
})->group('AC-10');
