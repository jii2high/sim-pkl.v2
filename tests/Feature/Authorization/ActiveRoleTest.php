<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('AC-11: denies abilities outside the active role and drops the previous role on switch', function () {
    // Stand-ins for the Kaprog and Guru actions the real app defines.
    Gate::define('application.verify', static fn (): bool => true);
    Gate::define('report.approve.step1', static fn (): bool => true);

    Route::middleware(['web', 'auth', 'active_role'])->group(function () {
        Route::get('/uji/kaprog', function () {
            Gate::authorize('application.verify');

            return response('ok');
        });

        Route::get('/uji/guru', function () {
            Gate::authorize('report.approve.step1');

            return response('ok');
        });
    });

    $user = User::factory()->create();
    $user->assignRole(['guru_pembimbing', 'kaprog']);

    $this->actingAs($user)->withSession(['active_role' => 'guru_pembimbing']);

    // Active role Guru: the Guru action is allowed, the Kaprog action is not.
    $this->get('/uji/guru')->assertOk();
    $this->get('/uji/kaprog')->assertForbidden();

    $this->post(route('active-role.update'), ['role' => 'kaprog'])->assertRedirect();

    // Active role Kaprog: the decision flips, so no Guru data/power lingers.
    $this->get('/uji/kaprog')->assertOk();
    $this->get('/uji/guru')->assertForbidden();

    // Requesting a role the user does not hold is rejected.
    $this->post(route('active-role.update'), ['role' => 'hubin'])->assertForbidden();

    expect(session('active_role'))->toBe('kaprog');
})->group('AC-11');

it('M1.3-2: revoking the active role blocks the next request without a new login', function () {
    Route::middleware(['web', 'auth', 'active_role'])
        ->get('/uji/peran', static fn () => response('ok'));

    $user = User::factory()->create();
    $user->assignRole('wali_kelas');

    $this->actingAs($user)->withSession(['active_role' => 'wali_kelas']);
    $this->get('/uji/peran')->assertOk();

    $user->removeRole('wali_kelas');
    $user->unsetRelation('roles');

    $this->get('/uji/peran')->assertForbidden();

    // Still the same authenticated session; only the role was revoked (BR-66).
    $this->assertAuthenticatedAs($user);
})->group('M1.3-2');
