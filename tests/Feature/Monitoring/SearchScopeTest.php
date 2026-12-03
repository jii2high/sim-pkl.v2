<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use Database\Seeders\Base\PermissionSeeder;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('AC-59: a search never leaks rows or counts outside the Walas scope', function () {
    $world = $this->monitoringWorld();
    $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Kelas A');
    $this->monitoringApplication($world, $world['classB'], ApplicationStatus::SedangPkl, 'Siswa Kelas B');
    $this->monitoringApplication($world, $world['classB'], ApplicationStatus::SedangPkl, 'Siswa Kelas B Lain');

    $this->actingAs($world['walasA'])
        ->withSession(['active_role' => Role::WaliKelas->value])
        ->get(route('monitoring.index', ['q' => 'Siswa Kelas B']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('students', 0)
            // The chip counts come from the scoped query, not the search, so
            // the other class never adds to them.
            ->where('counts.sedang_pkl', 1)
            ->where('counts.tidak_berlanjut', 0));
})->group('AC-59');
