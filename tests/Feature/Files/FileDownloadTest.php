<?php

use App\Enums\Role;
use App\Models\File;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function (): void {
    Storage::fake('local');

    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

function storedFile(User $uploader, array $overrides = []): File
{
    $file = File::factory()->create([
        'disk' => 'local',
        'uploaded_by' => $uploader->id,
        ...$overrides,
    ]);

    Storage::disk('local')->put($file->path, '%PDF-1.4 berkas uji');

    return $file;
}

it('M1.5-3: streams a PDF inline with nosniff for the uploader', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);
    $file = storedFile($user);

    $response = $this->actingAs($user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('files.show', ['file' => $file->uuid]));

    $response->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))
        ->toContain('inline')
        ->toContain('laporan.pdf');

    expect($response->streamedContent())->toBe('%PDF-1.4 berkas uji');
})->group('M1.5-3');

it('M1.5-3: sends Word files as attachments', function () {
    $user = User::factory()->create();
    $user->assignRole(Role::Siswa->value);
    $file = storedFile($user, [
        'path' => 'bimbingan/2026/11/berkas.docx',
        'original_name' => 'bimbingan.docx',
        'extension' => 'docx',
        'mime_type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ]);

    $response = $this->actingAs($user)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('files.show', ['file' => $file->uuid]));

    $response->assertOk();
    expect($response->headers->get('Content-Disposition'))->toContain('attachment');
})->group('M1.5-3');

it('M1.5-3: denies a file the policy does not allow', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $other->assignRole(Role::Siswa->value);

    $file = storedFile($owner);

    $this->actingAs($other)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('files.show', ['file' => $file->uuid]))
        ->assertForbidden();
})->group('M1.5-3');

it('M1.5-3: requires authentication and a known uuid', function () {
    $owner = User::factory()->create();
    $file = storedFile($owner);

    $this->get(route('files.show', ['file' => $file->uuid]))
        ->assertRedirect(route('login'));

    $reader = User::factory()->create();
    $reader->assignRole(Role::Hubin->value);

    $this->actingAs($reader)
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('files.show', ['file' => '00000000-0000-0000-0000-000000000000']))
        ->assertNotFound();
})->group('M1.5-3');
