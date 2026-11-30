<?php

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ActivationLink;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    Notification::fake();

    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('M1.4-1: creates the first Hubin account and one console audit row', function () {
    $this->artisan('app:create-hubin', [
        'email' => 'hubin@smkn1kotabekasi.sch.id',
        '--name' => 'Hubin Sekolah',
    ])->assertSuccessful();

    $user = User::query()->where('email_normalized', 'hubin@smkn1kotabekasi.sch.id')->sole();

    expect($user->name)->toBe('Hubin Sekolah')
        ->and($user->hasRole(Role::Hubin->value))->toBeTrue()
        ->and($user->isPendingActivation())->toBeTrue();

    $audit = AuditLog::query()->sole();

    expect($audit->actor_user_id)->toBeNull()
        ->and($audit->action)->toBe('user.create')
        ->and($audit->subject_type)->toBe(User::class)
        ->and($audit->subject_id)->toBe($user->id)
        ->and($audit->user_agent)->toBe('console');

    Notification::assertSentTo($user, ActivationLink::class);
});

it('M1.4-1: rejects an email outside the school domain', function () {
    $this->artisan('app:create-hubin', ['email' => 'hubin@example.com'])
        ->assertFailed();

    expect(User::query()->count())->toBe(0)
        ->and(AuditLog::query()->count())->toBe(0);

    Notification::assertNothingSent();
});

it('M1.4-1: refuses to create a duplicate account', function () {
    User::factory()->create(['email' => 'hubin@smkn1kotabekasi.sch.id']);

    $this->artisan('app:create-hubin', ['email' => 'hubin@smkn1kotabekasi.sch.id'])
        ->assertFailed();

    expect(User::query()->count())->toBe(1)
        ->and(AuditLog::query()->count())->toBe(0);
});
