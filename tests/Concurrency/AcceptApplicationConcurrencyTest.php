<?php

use App\Actions\Application\AcceptApplication;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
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
 * Declared outside the Pest test so the child process can unserialize it. It
 * mirrors the acceptance transaction: lock the application, accept, commit.
 */
function concurrentAccept(int $applicationId, int $kaprogId): Closure
{
    return function () use ($applicationId, $kaprogId): string {
        Auth::loginUsingId($kaprogId);
        session(['active_role' => Role::Kaprog->value]);

        try {
            app(AcceptApplication::class)->handle(
                Application::query()->findOrFail($applicationId),
            );

            return 'ok';
        } catch (HttpException $exception) {
            return (string) $exception->getStatusCode();
        }
    };
}

/**
 * M5.1-1: two simultaneous acceptances of the same application. The row lock
 * serializes them, so exactly one wins and the loser gets 409.
 */
it('M5.1-1: dua penerimaan serentak menghasilkan satu sukses dan satu 409', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
    ]);
    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory(),
        'academic_year_id' => $year->id,
        'quota_override' => 6,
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

    $studentUser = User::factory()->create();
    $studentUser->assignRole(Role::Siswa->value);
    $student = Student::factory()->create(['user_id' => $studentUser->id]);
    $enrollment = StudentEnrollment::factory()->create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
    ]);

    $reply = File::factory()->create(['category' => 'surat_balasan']);

    $application = Application::factory()->create([
        'student_enrollment_id' => $enrollment->id,
        'company_period_id' => $period->id,
        'status' => ApplicationStatus::MenungguBalasanPerusahaan->value,
        'company_reply_file_id' => $reply->id,
        'company_reply_uploaded_at' => now(),
    ]);

    $results = Concurrency::run([
        concurrentAccept($application->id, $kaprog->id),
        concurrentAccept($application->id, $kaprog->id),
    ]);

    $counts = array_count_values($results);
    ksort($counts);

    expect($counts)->toBe(['409' => 1, 'ok' => 1])
        ->and($application->fresh()->status)->toBe(ApplicationStatus::SedangPkl)
        ->and(ApplicationHistory::query()->where('action', 'accepted')->count())->toBe(1)
        ->and(DB::table('notifications')->count())->toBe(1);
})->group('concurrency')->group('M5.1-1');
