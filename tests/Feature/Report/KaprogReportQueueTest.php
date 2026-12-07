<?php

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('AC-29: the Kaprog Laporan page exposes paginated rows with metadata', function () {
    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);

    $this->actingAs($kaprog)
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('report.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kaprog/report/index')
            ->has('rows.data')
            ->where('rows.meta.current_page', 1)
            ->has('rows.meta.last_page')
            ->has('rows.meta.links')
            ->has('rows.links')
            ->has('waitingCount'));
})->group('AC-29');
