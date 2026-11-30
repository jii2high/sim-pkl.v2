<?php

use App\Actions\Company\MergeCompanies;
use App\Enums\Role;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

function mergeHubin(): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::Hubin->value);

    return $user;
}

function mergeApplication(AcademicYear $year, CompanyPeriod $period): Application
{
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->for($year)->for($major)->create();
    $enrollment = StudentEnrollment::factory()->create(['classroom_id' => $classroom->id]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
    ]);
}

it('M2.3-1: merge moves the period relations and writes an audit row', function () {
    $hubin = mergeHubin();
    $year = AcademicYear::factory()->create();

    $source = Company::factory()->create();
    $target = Company::factory()->create();

    $sourcePeriod = CompanyPeriod::factory()->create([
        'company_id' => $source->id,
        'academic_year_id' => $year->id,
    ]);
    $targetPeriod = CompanyPeriod::factory()->create([
        'company_id' => $target->id,
        'academic_year_id' => $year->id,
    ]);

    $application = mergeApplication($year, $sourcePeriod);

    $person = ExternalPerson::factory()->create();
    $contact = CompanyContact::factory()->create([
        'company_id' => $source->id,
        'external_person_id' => $person->id,
        'contact_role' => 'pembimbing_industri',
    ]);

    $this->actingAs($hubin);

    app(MergeCompanies::class)->handle($source, $target, $hubin);

    expect($application->fresh()->company_period_id)->toBe($targetPeriod->id)
        ->and(CompanyPeriod::query()->whereKey($sourcePeriod->id)->exists())->toBeFalse()
        ->and($contact->fresh()->company_id)->toBe($target->id);

    $source->refresh();
    expect($source->merged_into_company_id)->toBe($target->id)
        ->and($source->merged_at)->not->toBeNull()
        ->and($source->is_active)->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'company.merge',
        'subject_type' => Company::class,
        'subject_id' => $source->id,
    ]);
})->group('M2.3-1');

it('M2.3-1: merging into a company that already has the role ends the duplicate contact', function () {
    $hubin = mergeHubin();
    $target = Company::factory()->create();
    $source = Company::factory()->create();

    $targetPerson = ExternalPerson::factory()->create();
    $targetContact = CompanyContact::factory()->create([
        'company_id' => $target->id,
        'external_person_id' => $targetPerson->id,
        'contact_role' => 'kepala_industri',
    ]);

    $sourcePerson = ExternalPerson::factory()->create();
    $sourceContact = CompanyContact::factory()->create([
        'company_id' => $source->id,
        'external_person_id' => $sourcePerson->id,
        'contact_role' => 'kepala_industri',
    ]);

    $this->actingAs($hubin);

    app(MergeCompanies::class)->handle($source, $target, $hubin);

    expect($sourceContact->fresh()->ended_at)->not->toBeNull()
        ->and($targetContact->fresh()->ended_at)->toBeNull()
        ->and(CompanyContact::query()
            ->where('company_id', $target->id)
            ->where('contact_role', 'kepala_industri')
            ->whereNull('ended_at')
            ->count())->toBe(1);
})->group('M2.3-1');

it('M2.3-1: merge is refused for the same company or an already merged source', function () {
    $hubin = mergeHubin();
    $company = Company::factory()->create();

    $this->actingAs($hubin);

    expect(fn () => app(MergeCompanies::class)->handle($company, $company, $hubin))
        ->toThrow(ValidationException::class);

    $company->forceFill(['merged_at' => now()])->save();

    expect(fn () => app(MergeCompanies::class)->handle($company, Company::factory()->create(), $hubin))
        ->toThrow(ValidationException::class);
})->group('M2.3-1');

it('M2.3-1: a non-Hubin cannot merge companies over HTTP', function () {
    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);

    $source = Company::factory()->create();
    $target = Company::factory()->create();

    $this->actingAs($teacher)
        ->withSession(['active_role' => Role::GuruPembimbing->value])
        ->post(route('master-data.companies.merge'), [
            'source_company_id' => $source->id,
            'target_company_id' => $target->id,
        ])
        ->assertForbidden();
})->group('M2.3-1');
