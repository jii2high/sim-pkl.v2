<?php

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Report;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

it('AC-30: lembar pengesahan dibuat sekali dan dapat diunduh sebagai PDF', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::Legit, ApprovalStep::KepalaSekolah, [
        ApprovalStep::GuruPembimbing,
        ApprovalStep::Kaprog,
        ApprovalStep::PembimbingIndustri,
        ApprovalStep::KepalaIndustri,
        ApprovalStep::KepalaSekolah,
    ]);
    $report->forceFill(['legit_at' => now()])->save();

    $studentUser = $report->application->student->user;

    $this->actingAs($studentUser)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('report.approval-sheet', ['report' => $report->id]))
        ->assertRedirect();

    $report->refresh();

    expect($report->approval_sheet_file_id)->not->toBeNull();

    $fileId = $report->approval_sheet_file_id;

    // A second download reuses the stored file and keeps the token.
    $this->actingAs($studentUser)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('report.approval-sheet', ['report' => $report->id]))
        ->assertRedirect();

    $report->refresh();

    expect($report->approval_sheet_file_id)->toBe($fileId)
        ->and($report->public_token_hash)->not->toBeNull();

    $file = $report->approvalSheetFile;

    $this->actingAs($studentUser)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('files.show', ['file' => $file->uuid]))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');
})->group('AC-30');

it('AC-30: halaman verifikasi menampilkan versi per penanda tangan dan menunjuk versi final', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::Legit, ApprovalStep::KepalaSekolah, [
        ApprovalStep::GuruPembimbing,
        ApprovalStep::Kaprog,
        ApprovalStep::PembimbingIndustri,
        ApprovalStep::KepalaIndustri,
        ApprovalStep::KepalaSekolah,
    ], versionNo: 2);
    $report->forceFill([
        'legit_at' => now(),
        'public_token_hash' => hash('sha256', 'token-laporan'),
    ])->save();

    $this->get(route('report.verification', ['token' => 'token-laporan']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('public/report-verification')
            ->where('result.found', true)
            ->where('result.final_version_no', 2)
            ->has('result.signatures', 5));

    $this->get(route('report.verification', ['token' => 'token-palsu']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('result.found', false));
})->group('AC-30');

it('AC-30: lembar pengesahan hanya tersedia setelah laporan sah', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::DalamPengesahan, ApprovalStep::KepalaSekolah, [
        ApprovalStep::GuruPembimbing,
        ApprovalStep::Kaprog,
        ApprovalStep::PembimbingIndustri,
        ApprovalStep::KepalaIndustri,
    ]);
    $studentUser = $report->application->student->user;

    $this->actingAs($studentUser)
        ->withSession(['active_role' => Role::Siswa->value])
        ->get(route('report.approval-sheet', ['report' => $report->id]))
        ->assertStatus(409);

    expect(Report::query()->whereKey($report->id)->value('approval_sheet_file_id'))->toBeNull();
})->group('AC-30');
