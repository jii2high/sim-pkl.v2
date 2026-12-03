<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use Database\Seeders\Base\PermissionSeeder;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('AC-41: a Walas sees only their own class and cannot search another class', function () {
    $world = $this->monitoringWorld();
    $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Kelas A');
    $this->monitoringApplication($world, $world['classB'], ApplicationStatus::SedangPkl, 'Siswa Kelas B');

    $this->actingAs($world['walasA'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('monitoring.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('walas/monitoring/index')
            ->has('students', 1)
            ->where('students.0.name', 'Siswa Kelas A'));

    $this->actingAs($world['walasA'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('monitoring.index', ['q' => 'Siswa Kelas B']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('students', 0));
})->group('AC-41');

it('AC-41: a non-Walas cannot open the monitoring list', function () {
    $world = $this->monitoringWorld();

    $this->actingAs($world['kaprogA'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('monitoring.index'))
        ->assertForbidden();
})->group('AC-41');
