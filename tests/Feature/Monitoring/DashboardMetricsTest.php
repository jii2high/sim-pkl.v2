<?php

use App\Enums\ApplicationStatus;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Application;
use App\Models\Report;
use App\Services\Monitoring\DashboardMetrics;
use App\Services\Scope\VisibleTo;
use Database\Seeders\Base\PermissionSeeder;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

it('M8.3-1: M3 and M6 match the database counts inside the role scope', function () {
    $world = $this->monitoringWorld();
    $inScope = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'A1');
    $this->monitoringApplication($world, $world['classA'], ApplicationStatus::MenungguVerifikasiKaprog, 'A2');
    $this->monitoringApplication($world, $world['classB'], ApplicationStatus::SedangPkl, 'B1');

    Report::factory()->create([
        'application_id' => $inScope->id,
        'status' => ReportStatus::DalamPengesahan,
        'current_step' => 2,
    ]);

    $metrics = app(DashboardMetrics::class)->for(new VisibleTo($world['kaprogA'], Role::Kaprog));

    expect($metrics['applications']['sedang_pkl'])->toBe(
        Application::query()->where('major_id', $world['majorA']->id)->where('status', ApplicationStatus::SedangPkl->value)->count(),
    )->and($metrics['applications']['menunggu_verifikasi_kaprog'])->toBe(
        Application::query()->where('major_id', $world['majorA']->id)->where('status', ApplicationStatus::MenungguVerifikasiKaprog->value)->count(),
    )->and($metrics['reports']['dalam_pengesahan'])->toBe(1)
        ->and($metrics['applications']['sedang_pkl'])->toBe(1);

    $all = app(DashboardMetrics::class)->for(new VisibleTo($world['hubin'], Role::Hubin));

    expect($all['applications']['sedang_pkl'])->toBe(
        Application::query()->where('status', ApplicationStatus::SedangPkl->value)->count(),
    )->and($all['stuck'])->toBe(0);
})->group('M8.3-1');
