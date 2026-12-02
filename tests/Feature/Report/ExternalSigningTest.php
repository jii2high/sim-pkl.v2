<?php

use App\Actions\External\IssueLink;
use App\Actions\Report\ApproveExternalStep;
use App\Actions\Report\RejectExternalStep;
use App\Enums\ApprovalStep;
use App\Enums\ExternalLinkKind;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use App\Models\ReportApproval;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Report\Concerns\BuildsReportChain;

uses(BuildsReportChain::class);

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

function m64Pdf(string $name = 'laporan.pdf'): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        $name,
        "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n%%EOF",
    );
}

it('AC-04: reject di step 3 lalu revisi kembali ke step 3 tanpa membatalkan step 1-2', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);

    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    app(RejectExternalStep::class)->handle(
        $report,
        3,
        $signers['pembimbing'],
        'Lampiran kegiatan belum lengkap.',
    );

    expect($report->fresh()->status)->toBe(ReportStatus::MenungguRevisi);

    $student = $report->application->student->user;

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.revise'), ['file' => m64Pdf('revisi.pdf')])
        ->assertRedirect();

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::DalamPengesahan)
        ->and($report->current_step)->toBe(ApprovalStep::PembimbingIndustri)
        ->and($report->approvals()->where('step_no', 1)->value('status'))->toBe('approved')
        ->and($report->approvals()->where('step_no', 2)->value('status'))->toBe('approved')
        ->and($report->approvals()->where('step_no', 3)->value('status'))->toBe('waiting')
        ->and((int) $report->versions()->max('version_no'))->toBe(2);
})->group('AC-04');

it('AC-52: satu tautan memuat semua laporan yang menunggu penanda tangan', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);

    for ($i = 0; $i < 6; $i++) {
        $this->reportChainReport(
            $world,
            ReportStatus::DalamPengesahan,
            ApprovalStep::PembimbingIndustri,
            [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
            "Siswa {$i}",
        );
    }

    $issued = app(IssueLink::class)->handle(
        ExternalLinkKind::ReportSigning,
        $signers['pembimbing'],
        $signers['hubin'],
    );

    $this->withSession([
        'ext_link_id' => $issued->link->id,
        'ext_verified_at' => now()->toIso8601String(),
    ])->get(route('external.signer'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('portal/signer/index')
            ->has('items', 6));
})->group('AC-52');

it('M6.4-1: satu orang tidak menandatangani dua step kecuali pengecualian Hubin', function () {
    $world = $this->reportChainWorld();

    $person = ExternalPerson::factory()->create(['email_verified_at' => now()]);
    CompanyContact::factory()->create([
        'company_id' => $world['company']->id,
        'external_person_id' => $person->id,
        'contact_role' => 'pembimbing_industri',
        'starts_at' => now(),
        'ended_at' => null,
    ]);
    CompanyContact::factory()->create([
        'company_id' => $world['company']->id,
        'external_person_id' => $person->id,
        'contact_role' => 'kepala_industri',
        'starts_at' => now(),
        'ended_at' => null,
    ]);

    $hubin = User::factory()->create(['name' => 'Hubin Uji']);
    $hubin->assignRole(Role::Hubin->value);

    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    app(ApproveExternalStep::class)->handle($report, 3, $person);

    expect($report->fresh()->current_step)->toBe(ApprovalStep::KepalaIndustri);

    expect(fn () => app(ApproveExternalStep::class)->handle($report->fresh(), 4, $person))
        ->toThrow(HttpException::class);

    expect($report->approvals()->where('step_no', 4)->value('status'))->toBe('waiting');

    ReportApproval::query()
        ->where('report_id', $report->id)
        ->where('step_no', 4)
        ->update([
            'same_signer_exception_by' => $hubin->id,
            'same_signer_exception_reason' => 'Hanya ada satu penanda tangan di perusahaan ini.',
        ]);

    app(ApproveExternalStep::class)->handle($report->fresh(), 4, $person);

    expect($report->approvals()->where('step_no', 4)->value('status'))->toBe('approved');
})->group('M6.4-1');

it('AC-30: setelah reject step 3 dan revisi, v1 untuk step 1-2 dan v2 untuk step 3-5', function () {
    $world = $this->reportChainWorld();
    $signers = $this->reportChainExternalSigners($world);

    $report = $this->reportChainReport(
        $world,
        ReportStatus::DalamPengesahan,
        ApprovalStep::PembimbingIndustri,
        [ApprovalStep::GuruPembimbing, ApprovalStep::Kaprog],
    );

    app(RejectExternalStep::class)->handle(
        $report,
        3,
        $signers['pembimbing'],
        'Perbaiki bab metodologi dan lampiran.',
    );

    $student = $report->application->student->user;

    $this->actingAs($student)
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('report.revise'), ['file' => m64Pdf('revisi.pdf')])
        ->assertRedirect();

    app(ApproveExternalStep::class)->handle($report->fresh(), 3, $signers['pembimbing']);
    app(ApproveExternalStep::class)->handle($report->fresh(), 4, $signers['kepala']);

    $this->actingAs($world['principal'])
        ->withSession(['active_role' => Role::KepalaSekolah->value])
        ->patch(route('report.step5.approve', ['report' => $report->id]), [
            'current_password' => 'password',
        ])
        ->assertRedirect();

    $report->refresh();

    expect($report->status)->toBe(ReportStatus::Legit);

    $report->forceFill(['public_token_hash' => hash('sha256', 'token-ac30')])->save();

    $this->get(route('report.verification', ['token' => 'token-ac30']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('result.found', true)
            ->where('result.final_version_no', 2)
            ->where('result.signatures.0.version_no', 1)
            ->where('result.signatures.1.version_no', 1)
            ->where('result.signatures.2.version_no', 2)
            ->where('result.signatures.3.version_no', 2)
            ->where('result.signatures.4.version_no', 2));
})->group('AC-30');
