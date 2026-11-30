<?php

use App\Events\UserDeactivated;
use App\Events\UserPasswordReset;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('AC-50: a password change ends every other session and keeps this device', function () {
    $user = User::factory()->create();
    createSessionFor($user, 'other-device-a');
    createSessionFor($user, 'other-device-b');

    $this->actingAs($user)
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('PasswordBaru123', (string) $user->refresh()->password))->toBeTrue();

    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-a']);
    $this->assertDatabaseMissing('sessions', ['id' => 'other-device-b']);
    $this->assertAuthenticatedAs($user);
});

it('AC-50: deactivating an account ends every session it owns', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    createSessionFor($user, 'device-a');
    createSessionFor($user, 'device-b');
    createSessionFor($other, 'device-c');

    event(new UserDeactivated($user));

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    $this->assertDatabaseHas('sessions', ['id' => 'device-c']);
});

it('AC-50: an email password reset ends every session it owns', function () {
    $user = User::factory()->create();
    createSessionFor($user, 'device-a');
    createSessionFor($user, 'device-b');

    event(new UserPasswordReset($user));

    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
});
