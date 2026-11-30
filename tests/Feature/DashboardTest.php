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

it('redirects guests to the login page', function () {
    $this->get(route('beranda'))->assertRedirect(route('login'));
});

it('renders the dashboard of the session active role', function (string $role, string $page) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $this->actingAs($user)
        ->withSession(['active_role' => $role])
        ->get(route('beranda'))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia->component('dashboard/'.$page));
})->with([
    [Role::Siswa->value, 'siswa'],
    [Role::WaliKelas->value, 'wali-kelas'],
    [Role::GuruPembimbing->value, 'guru-pembimbing'],
    [Role::Kaprog->value, 'kaprog'],
    [Role::Hubin->value, 'hubin'],
    [Role::KepalaSekolah->value, 'kepala-sekolah'],
]);

it('forbids a session without an active role', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('beranda'))
        ->assertForbidden();
});

it('forbids an active role the account does not hold', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('beranda'))
        ->assertForbidden();
});
