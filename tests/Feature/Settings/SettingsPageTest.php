<?php

use App\Enums\FileCategory;
use App\Enums\Role;
use App\Models\File;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function settingsHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

it('M1.5-4: renders the Hubin settings page', function () {
    $this->actingAs(settingsHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/index')
            ->where('counter.lastNumber', 0)
            ->where('counter.lastUsedNumber', 0)
            ->has('limits.stuck_days')
            ->has('formats.pengantar.example'));
})->group('M1.5-4');

it('M1.5-4: only the Hubin role may open settings', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);

    $this->actingAs($user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('settings.edit'))
        ->assertForbidden();
})->group('M1.5-4');

it('M1.5-4: guests are sent to the login page', function () {
    $this->get(route('settings.edit'))->assertRedirect(route('login'));
})->group('M1.5-4');

it('M1.5-4: stores a changed setting and audits the old and new value', function () {
    $this->actingAs(settingsHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('settings.update'), [
            'stuck_days' => 15,
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('settings', ['setting_key' => 'stuck_days']);

    $log = DB::table('audit_logs')->where('action', 'settings.update')->orderByDesc('id')->first();

    expect($log)->not->toBeNull()
        ->and(json_decode((string) $log->old_values, true))->toBe(['value' => 10])
        ->and(json_decode((string) $log->new_values, true))->toBe(['value' => 15]);

    expect($log->active_role)->toBe(Role::Hubin->value);
})->group('M1.5-4');

it('M1.5-4: rejects a format without a no token and writes nothing', function () {
    $this->actingAs(settingsHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->patch(route('settings.update'), [
            'format_pengantar' => '421.5/{sisipan}/SMKN.1-CADISDIK WIL 3',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('format_pengantar');

    expect(DB::table('settings')->where('setting_key', 'letter_number_format.pengantar')->exists())->toBeFalse();
})->group('M1.5-4');

it('M1.5-4: stores the principal signature scan and points the setting at it', function () {
    Storage::fake('local');

    $upload = UploadedFile::fake()->create('ttd-kepsek.png', 100, 'image/png');

    $this->actingAs(settingsHubin())
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('settings.principal-signature'), ['signature' => $upload])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $file = File::query()->firstOrFail();
    $setting = DB::table('settings')->where('setting_key', 'principal_scan_file_id')->first();

    expect($file->category)->toBe(FileCategory::TtdKepsek)
        ->and($setting)->not->toBeNull()
        ->and(json_decode((string) $setting->value_json, true))->toBe($file->id);

    Storage::disk('local')->assertExists($file->path);

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'settings.principal_signature.upload',
        'subject_id' => $file->id,
    ]);
})->group('M1.5-4');
