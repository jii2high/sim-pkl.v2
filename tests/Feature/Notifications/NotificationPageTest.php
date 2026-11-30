<?php

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use App\Notifications\InAppNotification;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

function notifyUser(User $user, string $title, ?string $url = null): DatabaseNotification
{
    $user->notify(new InAppNotification(
        'application.submitted',
        $title,
        'Isi '.$title,
        $url,
        $user,
    ));

    /** @var DatabaseNotification $notification */
    $notification = $user->notifications()->latest('created_at')->firstOrFail();

    return $notification;
}

it('M1.6 panel: lists only the signed-in user rows and their unread count', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    notifyUser($user, 'Satu');
    notifyUser($user, 'Dua');
    notifyUser($user, 'Tiga');
    notifyUser($other, 'Milik orang lain');

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('notifications/index')
            ->where('unread', 3)
            ->where('notifications.total', 3)
            ->has('notifications.data', 3)
            ->where('notifications.data', fn ($rows): bool => collect($rows)->pluck('title')->sort()->values()->all() === ['Dua', 'Satu', 'Tiga'])
        );
});

it('M1.6 panel: paginates fifteen rows per page', function () {
    $user = User::factory()->create();

    foreach (range(1, 20) as $index) {
        notifyUser($user, 'Notifikasi '.$index);
    }

    $this->actingAs($user)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('notifications.data', 15)
            ->where('notifications.total', 20)
            ->where('notifications.last_page', 2)
            ->whereNot('notifications.next_page_url', null)
        );
});

it('M1.6 panel: marks every unread row as read', function () {
    $user = User::factory()->create();
    notifyUser($user, 'Satu');
    notifyUser($user, 'Dua');

    $this->actingAs($user)
        ->post(route('notifications.read-all'))
        ->assertRedirect();

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($user->notifications()->whereNull('read_at')->count())->toBe(0);
});

it('M1.6 panel: marks one row read and follows its internal link', function () {
    $user = User::factory()->create();
    $notification = notifyUser($user, 'Surat terbit', '/beranda');

    $this->actingAs($user)
        ->post(route('notifications.read', $notification))
        ->assertRedirect('/beranda');

    expect($notification->fresh()?->read_at)->not->toBeNull();
});

it('M1.6 panel: never follows a link outside the app', function () {
    $user = User::factory()->create();
    $notification = notifyUser($user, 'Tautan asing', 'https://contoh.test/keluar');

    $response = $this->actingAs($user)
        ->post(route('notifications.read', $notification));

    $response->assertRedirect();

    expect($response->headers->get('Location'))->not->toContain('contoh.test');
});

it('M1.6 panel: forbids reading another user row', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $notification = notifyUser($owner, 'Milik orang lain');

    $this->actingAs($intruder)
        ->post(route('notifications.read', $notification))
        ->assertForbidden();

    expect($notification->fresh()?->read_at)->toBeNull();
});

it('M1.6 panel: shares the unread badge as a deferred prop', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    notifyUser($user, 'Satu');
    notifyUser($user, 'Dua');

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('beranda'), [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
            'X-Inertia-Partial-Component' => 'dashboard/hubin',
            'X-Inertia-Partial-Data' => 'notifications',
        ])
        ->assertOk()
        ->assertJsonPath('props.notifications.unread', 2)
        ->assertJsonCount(2, 'props.notifications.items');
});

it('M1.6 panel: guests cannot open the notification page', function () {
    $this->get(route('notifications.index'))->assertRedirect(route('login'));
});
