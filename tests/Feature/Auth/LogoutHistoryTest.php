<?php

use App\Enums\Role;
use App\Models\User;
use Inertia\Support\SessionKey;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('AC-48: never lets the browser cache an authenticated page', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    $response = $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('beranda'));

    $response->assertOk();

    expect((string) $response->headers->get('Cache-Control'))
        ->toContain('no-store')
        ->toContain('no-cache')
        ->toContain('must-revalidate')
        ->toContain('max-age=0');
});

it('AC-48: encrypts browser history for the whole app', function () {
    expect(config('inertia.history.encrypt'))->toBeTrue();
});

it('AC-48: logging out clears the session and asks Inertia to clear history', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect(session(SessionKey::CLEAR_HISTORY))->toBeTrue();
});
