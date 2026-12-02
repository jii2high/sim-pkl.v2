<?php

use App\Actions\External\IssueLink;
use App\Actions\External\RevokeLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\ExternalPerson;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

function m63SessionActor(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('AC-51: sesi berakhir setelah tugas terakhir dan halaman selesai tampil', function () {
    $actor = m63SessionActor();
    $person = ExternalPerson::factory()->create();
    $issued = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);

    $this->withSession([
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.finished'))->assertOk();

    expect(session()->has('ext_link_id'))->toBeFalse();

    $this->get(route('external.home'))
        ->assertRedirect(route('external.invalid'));
})->group('AC-51');

it('M6.3-1: tautan yang dicabut langsung menutup sesi aktif', function () {
    $actor = m63SessionActor();
    $person = ExternalPerson::factory()->create();
    $issued = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);

    $this->withSession([
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.home'))->assertOk();

    app(RevokeLink::class)->handle($issued->link, $actor, 'uji');

    $this->withSession([
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.home'))
        ->assertRedirect(route('external.invalid'));

    expect(session()->has('ext_link_id'))->toBeFalse();
})->group('M6.3-1');
