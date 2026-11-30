<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

it('AC-47: ends every session of the account and signs this device out', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    createSessionFor($user, 'device-b');
    createSessionFor($other, 'device-c');

    $this->actingAs($user)
        ->delete(route('session.destroy-all'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Semua perangkat telah dikeluarkan.');

    $this->assertGuest();
    expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
    $this->assertDatabaseHas('sessions', ['id' => 'device-c']);
});

it('AC-47: requires a signed-in account', function () {
    $this->delete(route('session.destroy-all'))->assertRedirect(route('login'));
});
