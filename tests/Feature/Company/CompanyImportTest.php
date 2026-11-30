<?php

use App\Actions\Company\ImportCompanies;
use App\Enums\Role;
use App\Jobs\ProcessCompanyImport;
use App\Models\Company;
use App\Models\Import;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ImportSheet;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

function companyImportHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

function runCompanyImport(User $actor, UploadedFile $file): Import
{
    $import = app(ImportCompanies::class)->handle($file, $actor);

    (new ProcessCompanyImport($import->id))->handle(app(AuditLogger::class));

    return $import->fresh();
}

it('AC-13: imports new companies and updates the one matched by website', function () {
    Company::factory()->create([
        'name' => 'PT Lama',
        'website' => 'https://lama.co.id',
        'email' => 'lama@lama.co.id',
    ]);

    $import = runCompanyImport(companyImportHubin(), ImportSheet::xlsx(
        ImportSheet::companyHeadings(),
        [
            ['PT Baru Sejahtera', 'Jl. Baru 1', 'baru@contoh.co.id', 'baru.co.id', '021-111', 'Pak Budi'],
            ['PT Lama', 'Jl. Lama 9', 'lama@lama.co.id', 'www.lama.co.id/', '021-222', 'Bu Siti'],
        ],
    ));

    expect($import->status)->toBe('completed')
        ->and($import->imported_rows)->toBe(2)
        ->and($import->failed_rows)->toBe(0)
        ->and(Company::query()->count())->toBe(2)
        ->and(Company::query()->where('website_normalized', 'lama.co.id')->value('address'))->toBe('Jl. Lama 9');

    $this->assertDatabaseHas('audit_logs', ['action' => 'import.completed']);
})->group('AC-13');

it('AC-13: a row matching two companies is reported instead of merged silently', function () {
    Company::factory()->create(['email' => 'sama@contoh.co.id']);
    Company::factory()->create(['website' => 'sama.co.id']);

    $import = runCompanyImport(companyImportHubin(), ImportSheet::xlsx(
        ImportSheet::companyHeadings(),
        [
            ['PT Sama', 'Jl. Sama', 'sama@contoh.co.id', 'sama.co.id', '', 'Pak Andi'],
        ],
    ));

    expect($import->status)->toBe('partial')
        ->and($import->imported_rows)->toBe(0)
        ->and($import->failed_rows)->toBe(1)
        ->and(Company::query()->count())->toBe(2);
})->group('AC-13');

it('AC-13: a company row without a name is rejected with its row number', function () {
    $import = runCompanyImport(companyImportHubin(), ImportSheet::xlsx(
        ImportSheet::companyHeadings(),
        [
            ['', 'Jl. Tanpa Nama', 'tanpa@contoh.co.id', '', '', ''],
        ],
    ));

    expect($import->status)->toBe('partial')
        ->and($import->failed_rows)->toBe(1)
        ->and($import->errors_json[0]['row'])->toBe(2);
})->group('AC-13');

it('M2.3: a non-Hubin cannot upload the company sheet', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('master-data.companies.import'), [
            'file' => ImportSheet::xlsx(ImportSheet::companyHeadings(), [['PT Baru']]),
        ])
        ->assertForbidden();
})->group('M2.3-1');
