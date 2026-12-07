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

it('M8.3-1: the Kaprog dashboard carries tasks, metrics, and a stuck list', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Kaprog->value);

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('beranda'))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('dashboard/kaprog')
            ->where('role', Role::Kaprog->value)
            ->has('tasks')
            ->has('metrics.applications')
            ->has('metrics.reports')
            ->has('stuck'));
});

it('M8.3-2: the student Beranda without an application shows the start step and flow', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('beranda'))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('dashboard/siswa')
            ->where('nextStep.title', 'Belum ada pengajuan PKL')
            ->where('flow.current', 'pengajuan')
            ->has('flow.stages', 7)
            ->where('flow.stages.0.state', 'current')
            ->where('flow.stages.1.state', 'pending')
            ->has('notices', 0));
});

it('M8.3-3: the Hubin dashboard carries metrics and the operational task cards', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('beranda'))
        ->assertOk()
        ->assertInertia(fn (Assert $inertia) => $inertia
            ->component('dashboard/hubin')
            ->has('tasks')
            ->has('metrics')
            ->has('stuck'));
});
