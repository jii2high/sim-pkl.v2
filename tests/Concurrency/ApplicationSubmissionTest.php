<?php

use App\Actions\Application\SubmitApplication;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A task for `Concurrency::run` must be declared outside a class scope: the
 * child process has no Pest-generated test class to unserialize the closure
 * bindings against.
 */
function concurrentSubmit(int $userId, int $companyPeriodId): Closure
{
    return function () use ($userId, $companyPeriodId): string {
        Auth::loginUsingId($userId);
        session(['active_role' => Role::Siswa->value]);

        try {
            app(SubmitApplication::class)->handle($companyPeriodId);

            return 'ok';
        } catch (HttpException $exception) {
            return (string) $exception->getStatusCode();
        }
    };
}

/**
 * M3.1-1: two simultaneous submits for the same student. The row lock on
 * `students` serializes them, so exactly one wins and the loser gets 409.
 */
it('M3.1-1: dua submit serentak menghasilkan satu sukses dan satu 409', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $student = User::factory()->create();
    $student->assignRole(Role::Siswa->value);
    $studentRow = Student::factory()->create(['user_id' => $student->id]);
    StudentEnrollment::factory()->create([
        'student_id' => $studentRow->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);

    $kaprog = User::factory()->create();
    $kaprog->assignRole(Role::Kaprog->value);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $kaprog->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'kaprog',
    ]);

    $period = CompanyPeriod::factory()->create(['academic_year_id' => $year->id]);

    $results = Concurrency::run([
        concurrentSubmit($student->id, $period->id),
        concurrentSubmit($student->id, $period->id),
    ]);

    $counts = array_count_values($results);
    ksort($counts);

    expect($counts)->toBe(['409' => 1, 'ok' => 1])
        ->and(Application::query()->count())->toBe(1)
        ->and(ApplicationHistory::query()->where('action', 'submitted')->count())->toBe(1)
        ->and(DB::table('notifications')->count())->toBe(1);
})->group('concurrency');
