<?php

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\Report;
use App\Models\ReportApproval;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(PermissionSeeder::class);
});

it('M6.2-1: step 2 ditolak bila step 1 belum disetujui', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::DalamPengesahan, ApprovalStep::Kaprog);

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->patch(route('report.step2.approve', ['report' => $report->id]), [
            'current_password' => 'password',
        ])
        ->assertStatus(409);

    expect($report->fresh()->status)->toBe(ReportStatus::DalamPengesahan)
        ->and(ReportApproval::query()->where('report_id', $report->id)->where('step_no', 2)->value('status'))
        ->toBe('waiting');
})->group('M6.2-1');

it('M6.2-1: step 1 disetujui memindahkan rantai ke step 2', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::DalamPengesahan, ApprovalStep::GuruPembimbing);

    $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->patch(route('report.step1.approve', ['report' => $report->id]), [
            'current_password' => 'password',
        ])
        ->assertRedirect();

    $report->refresh();

    expect($report->current_step)->toBe(ApprovalStep::Kaprog)
        ->and(ReportApproval::query()->where('report_id', $report->id)->where('step_no', 1)->value('status'))
        ->toBe('approved');
})->group('M6.2-1');

it('M6.2-1: kata sandi salah menolak tanda tangan', function () {
    $world = $this->reportChainWorld();
    $report = $this->reportChainReport($world, ReportStatus::DalamPengesahan, ApprovalStep::GuruPembimbing);

    $this->actingAs($world['teacher'])
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->patch(route('report.step1.approve', ['report' => $report->id]), [
            'current_password' => 'salah',
        ])
        ->assertSessionHasErrors('current_password');

    expect(ReportApproval::query()->where('report_id', $report->id)->where('step_no', 1)->value('status'))
        ->toBe('waiting');
})->group('M6.2-1');

it('AC-29: bulk 10 laporan dengan 2 belum memenuhi urutan menyisakan 8 berhasil dan 2 gagal', function () {
    $world = $this->reportChainWorld();

    $ready = [];
    for ($i = 0; $i < 8; $i++) {
        $ready[] = $this->reportChainReport(
            $world,
            ReportStatus::DalamPengesahan,
            ApprovalStep::Kaprog,
            [ApprovalStep::GuruPembimbing],
            "Siap {$i}",
        );
    }

    $blocked = [];
    for ($i = 0; $i < 2; $i++) {
        $blocked[] = $this->reportChainReport(
            $world,
            ReportStatus::DalamPengesahan,
            ApprovalStep::Kaprog,
            [],
            "Belum {$i}",
        );
    }

    $ids = array_map(fn (Report $report): int => $report->id, array_merge($ready, $blocked));

    $this->actingAs($world['kaprog'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->post(route('report.step2.bulk'), [
            'report_ids' => $ids,
            'current_password' => 'password',
        ])
        ->assertRedirect();

    $approved = ReportApproval::query()
        ->whereIn('report_id', $ids)
        ->where('step_no', 2)
        ->where('status', 'approved')
        ->count();

    expect($approved)->toBe(8)
        ->and(ReportApproval::query()
            ->whereIn('report_id', array_map(fn (Report $report): int => $report->id, $blocked))
            ->where('step_no', 2)
            ->where('status', 'approved')
            ->count())->toBe(0);
})->group('AC-29');

it('AC-54: TTD massal tanpa kata sandi tidak menandatangani apa pun', function () {
    $world = $this->reportChainWorld();
    $ids = [];

    for ($i = 0; $i < 12; $i++) {
        $ids[] = $this->reportChainReport(
            $world,
            ReportStatus::DalamPengesahan,
            ApprovalStep::KepalaSekolah,
            [
                ApprovalStep::GuruPembimbing,
                ApprovalStep::Kaprog,
                ApprovalStep::PembimbingIndustri,
                ApprovalStep::KepalaIndustri,
            ],
            "Siswa {$i}",
        )->id;
    }

    // No confirmation password: the request is rejected, nothing is signed.
    $this->actingAs($world['principal'])
        ->withSession(['active_role' => Role::KepalaSekolah->value])
        ->post(route('report.step5.bulk'), ['report_ids' => $ids])
        ->assertSessionHasErrors('current_password');

    expect(Report::query()->whereIn('id', $ids)->where('status', ReportStatus::Legit->value)->count())
        ->toBe(0);

    // Wrong password: every item fails, nothing is signed.
    $this->actingAs($world['principal'])
        ->withSession(['active_role' => Role::KepalaSekolah->value])
        ->post(route('report.step5.bulk'), [
            'report_ids' => $ids,
            'current_password' => 'salah',
        ])
        ->assertRedirect();

    expect(Report::query()->whereIn('id', $ids)->where('status', ReportStatus::Legit->value)->count())
        ->toBe(0);

    // Correct password: all twelve are signed.
    $this->actingAs($world['principal'])
        ->withSession(['active_role' => Role::KepalaSekolah->value])
        ->post(route('report.step5.bulk'), [
            'report_ids' => $ids,
            'current_password' => 'password',
        ])
        ->assertRedirect();

    expect(Report::query()->whereIn('id', $ids)->where('status', ReportStatus::Legit->value)->count())
        ->toBe(12);
})->group('AC-54');
