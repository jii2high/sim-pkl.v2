<?php

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\ReportApproval;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

it('M6.2-2: bulk 50 laporan internal selesai dalam 10 detik', function () {
    $world = $this->reportChainWorld();
    $ids = [];

    for ($i = 0; $i < 50; $i++) {
        $ids[] = $this->reportChainReport(
            $world,
            ReportStatus::DalamPengesahan,
            ApprovalStep::Kaprog,
            [ApprovalStep::GuruPembimbing],
            "Bulk {$i}",
        )->id;
    }

    $start = microtime(true);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('report.step2.bulk'), [
            'report_ids' => $ids,
            'current_password' => 'password',
        ])
        ->assertRedirect();

    $elapsed = microtime(true) - $start;

    $approved = ReportApproval::query()
        ->whereIn('report_id', $ids)
        ->where('step_no', 2)
        ->where('status', 'approved')
        ->count();

    expect($approved)->toBe(50)
        ->and($elapsed)->toBeLessThan(10.0);
})->group('M6.2-2');
