<?php

use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyProposal;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array{year: AcademicYear, studentUser: User, student: Student, hubin: User}
 */
function m101World(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);

    $studentUser = User::factory()->create(['name' => 'Siswa Usulan']);
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);

    $hubin = User::factory()->create();
    $hubin->assignRole(Role::Hubin->value);

    return compact('year', 'studentUser', 'student', 'hubin');
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function m101Payload(array $overrides = []): array
{
    return array_merge([
        'name' => 'PT Usulan Baru',
        'address' => 'Jl. Baru No. 1',
        'phone' => '0211234567',
        'email' => 'kontak@usulan.test',
        'contact_name' => 'Budi Usulan',
        'contact_phone' => '081298765432',
    ], $overrides);
}

it('AC-82: siswa mengirim usulan perusahaan baru dan tercatat menunggu', function () {
    $world = m101World();

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.proposals.store'), m101Payload())
        ->assertRedirect();

    $this->assertDatabaseHas('company_proposals', [
        'student_id' => $world['student']->id,
        'name' => 'PT Usulan Baru',
        'status' => 'menunggu',
    ]);

    $this->assertDatabaseHas('audit_logs', ['action' => 'company.proposal.submitted']);
})->group('AC-82');

it('AC-82: nama perusahaan yang sudah terdaftar ditolak', function () {
    $world = m101World();
    Company::factory()->create(['name' => 'PT Usulan Baru']);

    $this->actingAs($world['studentUser'])
        ->withSession(['active_role' => Role::Siswa->value])
        ->post(route('applications.proposals.store'), m101Payload())
        ->assertSessionHasErrors('name');

    expect(CompanyProposal::query()->count())->toBe(0);
})->group('AC-82');

it('AC-83: Hubin menyetujui usulan dan perusahaan serta periode dibuat', function () {
    $world = m101World();

    $proposal = CompanyProposal::factory()->create([
        'student_id' => $world['student']->id,
        'academic_year_id' => $world['year']->id,
        'name' => 'PT Disetujui',
        'status' => 'menunggu',
    ]);

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.proposals.approve', $proposal))
        ->assertRedirect();

    $proposal->refresh();

    expect($proposal->status->value)->toBe('divalidasi')
        ->and($proposal->company_id)->not->toBeNull()
        ->and($proposal->company_period_id)->not->toBeNull();

    $this->assertDatabaseHas('companies', [
        'id' => $proposal->company_id,
        'name' => 'PT Disetujui',
    ]);

    $this->assertDatabaseHas('company_periods', [
        'id' => $proposal->company_period_id,
        'academic_year_id' => $world['year']->id,
        'is_active' => 1,
    ]);

    $this->assertDatabaseHas('audit_logs', ['action' => 'company.proposal.approved']);
})->group('AC-83');

it('AC-83: Hubin menolak usulan wajib beralasan', function () {
    $world = m101World();

    $proposal = CompanyProposal::factory()->create([
        'student_id' => $world['student']->id,
        'academic_year_id' => $world['year']->id,
        'name' => 'PT Ditolak',
        'status' => 'menunggu',
    ]);

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.proposals.reject', $proposal), [])
        ->assertSessionHasErrors('review_note');

    $this->actingAs($world['hubin'])
        ->withSession(['active_role' => Role::Hubin->value])
        ->post(route('master-data.proposals.reject', $proposal), [
            'review_note' => 'Data perusahaan belum lengkap, silakan perbaiki.',
        ])
        ->assertRedirect();

    expect($proposal->fresh()->status->value)->toBe('ditolak')
        ->and($proposal->fresh()->review_note)->toContain('belum lengkap');
})->group('AC-83');
