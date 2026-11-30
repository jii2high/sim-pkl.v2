<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the profile page with the session active role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->where('activeRole', Role::Hubin->value),
        );
});

it('updates the display name', function () {
    $user = User::factory()->create(['name' => 'Nama Lama']);

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => 'Nama Baru'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->name)->toBe('Nama Baru');
});

it('requires a name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('never changes the school email, even when one is submitted', function () {
    $user = User::factory()->create();
    $email = $user->email;

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'orang-lain@example.com',
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->email)->toBe($email);
});

it('changes the password when the current one is correct', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('PasswordBaru123', (string) $user->refresh()->password))->toBeTrue();
});

it('rejects a wrong current password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password-yang-salah',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertSessionHasErrors('current_password');

    expect(Hash::check('password', (string) $user->refresh()->password))->toBeTrue();
});

it('enforces the password policy', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'pendek',
            'password_confirmation' => 'pendek',
        ])
        ->assertSessionHasErrors('password');
});

it('requires a password confirmation that matches', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordLain123',
        ])
        ->assertSessionHasErrors('password');
});
