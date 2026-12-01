<?php

use App\Actions\Application\ApproveByWalas;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\IntroductionGroup;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;

/**
 * Declared outside the Pest test class so the child process can unserialize it.
 */
function concurrentWalasApprove(int $walasId, int $applicationId): Closure
{
    return function () use ($walasId, $applicationId): string {
        Auth::loginUsingId($walasId);
        session(['active_role' => Role::WaliKelas->value]);

        app(ApproveByWalas::class)->handle(
            Application::query()->findOrFail($applicationId),
        );

        return 'ok';
    };
}

it('M3.3-2: grup berisi 5 dan dua approve serentak menghasilkan grup 6 dan 1', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'name' => 'XII-CONC',
    ]);
    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);

    $walas = User::factory()->create();
    $walas->assignRole(Role::WaliKelas->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $walas->id,
        'academic_year_id' => $year->id,
        'major_id' => null,
        'classroom_id' => $classroom->id,
        'assignment_role' => 'walas',
    ]);

    $makeApplication = function () use ($year, $classroom, $period): Application {
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => Student::factory(),
            'classroom_id' => $classroom->id,
            'academic_year_id' => $year->id,
        ]);

        return Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'company_period_id' => $period->id,
            'status' => ApplicationStatus::MenungguTtdWalas->value,
        ]);
    };

    $firstFive = collect(range(1, 5))->map($makeApplication);

    Auth::loginUsingId($walas->id);
    session(['active_role' => Role::WaliKelas->value]);

    foreach ($firstFive as $application) {
        app(ApproveByWalas::class)->handle($application);
    }

    expect(IntroductionGroup::query()->count())->toBe(1)
        ->and(IntroductionGroup::query()->firstOrFail()->members()->count())->toBe(5);

    $left = $makeApplication();
    $right = $makeApplication();

    $results = Concurrency::run([
        concurrentWalasApprove($walas->id, $left->id),
        concurrentWalasApprove($walas->id, $right->id),
    ]);

    $groups = IntroductionGroup::query()->orderBy('id')->get();

    $counts = array_count_values($results);
    ksort($counts);

    expect($counts)->toBe(['ok' => 2])
        ->and($groups)->toHaveCount(2)
        ->and($groups[0]->members()->count())->toBe(6)
        ->and($groups[0]->closed_at)->not->toBeNull()
        ->and($groups[1]->members()->count())->toBe(1)
        ->and($groups[1]->closed_at)->toBeNull()
        ->and(IntroductionGroup::query()
            ->whereNull('letter_id')
            ->whereNull('closed_at')
            ->count())->toBe(1)
        ->and($left->fresh()->status)->toBe(ApplicationStatus::MenungguSuratPengantar)
        ->and($right->fresh()->status)->toBe(ApplicationStatus::MenungguSuratPengantar);
})->group('concurrency');
