<?php

use App\Enums\ApprovalStep;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ReportApproval;
use App\Models\ReportApprovalEvent;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

it('AC-31: fallback wajib alasan dan bukti, menandai sah atas nama signer, serta masuk audit', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);

    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    // Proof is mandatory.
    $this->actingAs($signers['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('report.fallback', ['report' => $report->id]), [
            'reason' => 'Pembimbing tidak merespons.',
        ])
        ->assertSessionHasErrors('proof');

    expect($report->approvals()->where('step_no', 3)->value('status'))->toBe('waiting');

    // Valid fallback.
    $this->actingAs($signers['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('report.fallback', ['report' => $report->id]), [
            'reason' => 'Pembimbing industri tidak merespons setelah dihubungi.',
            'proof' => UploadedFile::fake()->createWithContent('bukti.pdf', '%PDF-1.4 bukti'),
        ])
        ->assertRedirect();

    $approval = ReportApproval::query()
        ->where('report_id', $report->id)
        ->where('step_no', 3)
        ->firstOrFail();

    expect($approval->status)->toBe('approved')
        ->and($approval->method)->toBe('fallback')
        ->and($approval->signer_external_person_id)->toBe($signers['pembimbing']->id)
        ->and(ReportApprovalEvent::query()
            ->where('report_id', $report->id)
            ->where('step_no', 3)
            ->where('method', 'fallback')
            ->exists())->toBeTrue()
        ->and(AuditLog::query()
            ->where('action', 'report.fallback_signed')
            ->where('subject_id', $report->id)
            ->exists())->toBeTrue();
})->group('AC-31');
