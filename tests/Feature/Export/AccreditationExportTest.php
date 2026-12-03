<?php

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Exports\AccreditationExport;
use App\Models\AuditLog;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Tests\Feature\Monitoring\Concerns\BuildsMonitoringWorld;

uses(BuildsMonitoringWorld::class);

beforeEach(function (): void {
    Storage::fake('local');
    Notification::fake();
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<string, mixed>  $world
 */
it('M8.4-1: the workbook headings carry the letter numbers and the final grade', function () {
    $world = $this->monitoringWorld();
    $scheme = GradingScheme::factory()->create([
        'major_id' => $world['majorA']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    $released = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Lulus');
    FinalGrade::factory()->create([
        'application_id' => $released->id,
        'scheme_id' => $scheme->id,
        'final_score' => '85.00',
        'is_pass' => true,
        'is_current' => true,
        'released_by' => $world['hubin']->id,
        'released_at' => now(),
    ]);

    $unreleased = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Belum Rilis');
    FinalGrade::factory()->create([
        'application_id' => $unreleased->id,
        'scheme_id' => $scheme->id,
        'final_score' => '70.00',
        'is_pass' => false,
        'is_current' => true,
        'released_at' => null,
    ]);

    $draft = $this->monitoringApplication($world, $world['classA'], ApplicationStatus::Draft, 'Siswa Draf');

    $export = new AccreditationExport($world['year']->id);

    expect($export->headings())->toContain('Nomor Surat Pengantar')
        ->and($export->headings())->toContain('Nomor Surat Keterangan')
        ->and($export->headings())->toContain('Nilai Akhir')
        ->and($export->headings())->toContain('Status Lulus');

    $ids = $export->query()->pluck('id')->all();

    expect($ids)->toContain($released->id)
        ->and($ids)->toContain($unreleased->id)
        ->and($ids)->not->toContain($draft->id);

    $releasedRow = $export->map($export->query()->whereKey($released->id)->firstOrFail());
    $unreleasedRow = $export->map($export->query()->whereKey($unreleased->id)->firstOrFail());

    expect($releasedRow[13])->toBe('85,00')
        ->and($releasedRow[14])->toBe('Lulus')
        ->and($unreleasedRow[13])->toBe('-')
        ->and($unreleasedRow[14])->toBe('-');
})->group('M8.4-1');

it('AC-44: Hubin downloads the workbook and the export is audited', function () {
    $world = $this->monitoringWorld();
    $this->monitoringApplication($world, $world['classA'], ApplicationStatus::SedangPkl, 'Siswa Ekspor');

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('export.accreditation', ['academic_year_id' => $world['year']->id]))
        ->assertOk()
        ->assertDownload('ekspor-akreditasi.xlsx');

    expect(AuditLog::query()->where('action', 'export.accreditation')->exists())->toBeTrue();
})->group('AC-44');

it('AC-44: a failed export returns no download and leaves no partial file', function () {
    $world = $this->monitoringWorld();

    Excel::shouldReceive('store')
        ->once()
        ->andThrow(new RuntimeException('Disk penuh.'));

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->get(route('export.accreditation', ['academic_year_id' => $world['year']->id]))
        ->assertStatus(500);

    expect(Storage::disk('local')->allFiles('exports'))->toBe([]);
})->group('AC-44');

it('AC-44: only Hubin may export', function () {
    $world = $this->monitoringWorld();

    $this->actingAs($world['kaprogA'])
        ->withSession(['active_role' => Role::Kaprog->value])
        ->get(route('export.accreditation', ['academic_year_id' => $world['year']->id]))
        ->assertForbidden();
})->group('AC-44');
