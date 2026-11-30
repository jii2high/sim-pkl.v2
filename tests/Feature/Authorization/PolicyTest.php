<?php

use App\Enums\Role;
use App\Models\File;
use App\Models\User;
use Spatie\Permission\Models\Role as SpatieRole;

beforeEach(function () {
    foreach (Role::cases() as $role) {
        SpatieRole::findOrCreate($role->value, 'web');
    }
});

it('enforces account scope in UserPolicy instead of the permission map', function () {
    $hubin = User::factory()->create();
    $hubin->assignRole('hubin');

    $student = User::factory()->create();
    $student->assignRole('siswa');

    $other = User::factory()->create();

    $this->actingAs($hubin)->withSession(['active_role' => 'hubin']);
    expect($hubin->can('view', $student))->toBeTrue();

    $this->actingAs($student)->withSession(['active_role' => 'siswa']);
    expect($student->can('view', $student))->toBeTrue()
        ->and($student->can('view', $other))->toBeFalse();
});

it('lets only the uploader or Hubin see a file', function () {
    $student = User::factory()->create();
    $student->assignRole('siswa');

    $hubin = User::factory()->create();
    $hubin->assignRole('hubin');

    $own = File::factory()->create(['uploaded_by' => $student->id]);
    $foreign = File::factory()->create(['uploaded_by' => $hubin->id]);

    $this->actingAs($student)->withSession(['active_role' => 'siswa']);
    expect($student->can('view', $own))->toBeTrue()
        ->and($student->can('view', $foreign))->toBeFalse();

    $this->actingAs($hubin)->withSession(['active_role' => 'hubin']);
    expect($hubin->can('view', $foreign))->toBeTrue();
});
