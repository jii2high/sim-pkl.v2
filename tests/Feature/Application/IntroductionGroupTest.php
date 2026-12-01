<?php

use App\Actions\Application\ApproveByWalas;
use App\Actions\Application\CancelApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use App\Models\Letter;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;

beforeEach(function (): void {
    $this->seed(PermissionSeeder::class);
});

/**
 * @return array<string, mixed>
 */
function groupWorld(): array
{
    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-GRP',
    ]);
    $company = Company::factory()->create();
    $period = CompanyPeriod::factory()->create([
        'company_id' => $company->id,
        'academic_year_id' => $year->id,
    ]);

    $walas = User::factory()->create();
    $walas->assignRole(Role::WaliKelas->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $walas->id,
        'academic_year_id' => $year->id,
        'major_id' => null,
        'classroom_id' => $classroom->id,
        'assignment_role' => 'walas',
    ]);

    return compact('year', 'major', 'classroom', 'company', 'period', 'walas');
}

/**
 * @param  array<string, mixed>  $world
 */
function groupApplication(array $world): Application
{
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => Student::factory(),
        'classroom_id' => $world['classroom']->id,
        'academic_year_id' => $world['year']->id,
    ]);

    return Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $world['period']->id,
        'status' => ApplicationStatus::MenungguTtdWalas->value,
    ]);
}

/**
 * @param  array<string, mixed>  $world
 */
function groupApprove(array $world, Application $application): void
{
    test()->actingAs($world['walas']);
    session(['active_role' => Role::WaliKelas->value]);

    app(ApproveByWalas::class)->handle($application);
}

it('M3.3-1: tujuh siswa lolos gate pada perusahaan dan periode sama membentuk dua kelompok ukuran 6 dan 1', function () {
    $world = groupWorld();
    $applications = collect(range(1, 7))->map(fn () => groupApplication($world));

    foreach ($applications as $application) {
        groupApprove($world, $application);
    }

    $groups = IntroductionGroup::query()
        ->where('company_period_id', $world['period']->id)
        ->orderBy('id')
        ->get();

    expect($groups)->toHaveCount(2)
        ->and($groups[0]->members()->count())->toBe(6)
        ->and($groups[0]->closed_at)->not->toBeNull()
        ->and($groups[1]->members()->count())->toBe(1)
        ->and($groups[1]->closed_at)->toBeNull()
        ->and($groups[1]->letter_id)->toBeNull()
        ->and(IntroductionGroupMember::query()->count())->toBe(7)
        ->and(IntroductionGroupMember::query()->distinct()->pluck('application_id'))
        ->toHaveCount(7);

    $applications->each(
        fn (Application $application) => expect($application->fresh()->status)
            ->toBe(ApplicationStatus::MenungguSuratPengantar),
    );
});

it('M3.3-3: siswa yang dibatalkan sebelum surat terbit hilang dari kelompoknya', function () {
    $world = groupWorld();
    $application = groupApplication($world);

    groupApprove($world, $application);

    $group = IntroductionGroup::query()
        ->where('company_period_id', $world['period']->id)
        ->firstOrFail();

    expect($group->members()->count())->toBe(1);

    test()->actingAs($application->student->user);
    session(['active_role' => Role::Siswa->value]);

    app(CancelApplication::class)->handle($application->fresh());

    expect($application->fresh()->status)->toBe(ApplicationStatus::Dibatalkan)
        ->and(IntroductionGroupMember::query()
            ->where('application_id', $application->id)
            ->exists())->toBeFalse()
        ->and($group->members()->count())->toBe(0);
});

it('M3.3-3: pembatalan setelah surat terbit mempertahankan keanggotaan', function () {
    $world = groupWorld();
    $application = groupApplication($world);

    groupApprove($world, $application);

    $group = IntroductionGroup::query()
        ->where('company_period_id', $world['period']->id)
        ->firstOrFail();

    $letter = Letter::factory()->create([
        'company_period_id' => $world['period']->id,
    ]);
    $group->forceFill(['letter_id' => $letter->id])->save();

    test()->actingAs($application->student->user);
    session(['active_role' => Role::Siswa->value]);

    app(CancelApplication::class)->handle($application->fresh());

    expect($application->fresh()->status)->toBe(ApplicationStatus::Dibatalkan)
        ->and(IntroductionGroupMember::query()
            ->where('application_id', $application->id)
            ->exists())->toBeTrue()
        ->and($group->members()->count())->toBe(1);
});
