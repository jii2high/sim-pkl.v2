<?php

use App\Enums\Role;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('AC-49: shares the moment the session expires', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    $this->freezeTime();

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('beranda'))
        ->assertInertia(fn (Assert $page) => $page
            ->where(
                'session.expiresAt',
                now()->addMinutes((int) config('session.lifetime'))->getTimestampMs(),
            ),
        );

    expect((int) config('session.lifetime'))->toBe(60);
});

it('AC-49: extends the session without reloading the page', function () {
    $user = User::factory()->create();
    $this->freezeTime();

    $this->actingAs($user)
        ->post(route('session.extend'))
        ->assertNoContent();

    expect(session('_extended_at'))->toBe(now()->getTimestamp());
});

it('AC-49: refuses to extend a session that is already gone', function () {
    $this->post(route('session.extend'))->assertRedirect(route('login'));
});
