<?php

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\ExternalAccessChallenge;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

function m63Actor(string $role = Role::Hubin->value): User
{
    $user = User::factory()->create();
    $user->assignRole($role);

    return $user;
}

it('AC-27: menerbitkan ulang mencabut tautan lama dan menyisakan satu tautan aktif', function () {
    $actor = m63Actor();
    $person = ExternalPerson::factory()->create();

    $first = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);
    $second = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);

    expect(ExternalAccessLink::query()->where('external_person_id', $person->id)->whereNull('revoked_at')->count())
        ->toBe(1)
        ->and($first->link->fresh()->revoked_at)->not->toBeNull()
        ->and($second->link->fresh()->revoked_at)->toBeNull();

    $this->get(route('external.entry', ['token' => $first->token]))
        ->assertInertia(fn ($page) => $page->component('portal/invalid'));
})->group('AC-27');

it('AC-28: OTP salah tiga kali membuat tautan tidak valid dan dapat diterbitkan ulang', function () {
    $actor = m63Actor();
    $person = ExternalPerson::factory()->create();
    $issued = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);
    $token = $issued->token;

    $this->post(route('external.otp.request', ['token' => $token]))->assertRedirect();

    $challenge = ExternalAccessChallenge::query()->latest('id')->firstOrFail();
    $challenge->forceFill(['code_hash' => Hash::make('111111')])->save();

    for ($i = 0; $i < 3; $i++) {
        $this->post(route('external.otp.verify', ['token' => $token]), ['code' => '000000'])
            ->assertRedirect();
    }

    $link = $issued->link->fresh();

    expect($link->revoked_at)->not->toBeNull()
        ->and($link->revoke_reason)->toBe('otp_gagal');

    $reissued = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);

    expect(ExternalAccessLink::query()->where('external_person_id', $person->id)->whereNull('revoked_at')->count())
        ->toBe(1)
        ->and($reissued->link->fresh()->revoked_at)->toBeNull();
})->group('AC-28');

it('AC-81: OTP salah dan tautan tak dikenal memberi respons netral tanpa data target', function () {
    $actor = m63Actor();
    $person = ExternalPerson::factory()->create(['full_name' => 'Nama Rahasia']);
    $issued = app(IssueLink::class)->handle(ExternalLinkKind::ReportSigning, $person, $actor);

    $this->post(route('external.otp.request', ['token' => $issued->token]));

    $challenge = ExternalAccessChallenge::query()->latest('id')->firstOrFail();
    $challenge->forceFill(['code_hash' => Hash::make('111111')])->save();

    $this->post(route('external.otp.verify', ['token' => $issued->token]), ['code' => '000000'])
        ->assertSessionHasErrors([
            'code' => 'Kode tidak valid atau tautan tidak dapat digunakan.',
        ]);

    $this->get(route('external.entry', ['token' => str_repeat('z', 48)]))
        ->assertInertia(fn ($page) => $page->component('portal/invalid'));
})->group('AC-81');
