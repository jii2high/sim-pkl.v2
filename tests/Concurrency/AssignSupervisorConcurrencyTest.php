<?php

use App\Actions\Supervision\AssignSupervisor;
use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Letter;
use App\Models\Major;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Settings\SettingsRepository;
use Database\Seeders\Base\PermissionSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Declared outside the Pest test so the child process can unserialize it. Two
 * plots into the same company period race on the `company_periods` lock.
 */
function concurrentPlot(int $periodId, int $teacherId, int $applicationId, int $actorId): Closure
{
    return function () use ($periodId, $teacherId, $applicationId, $actorId): string {
        Auth::loginUsingId($actorId);
        session(['active_role' => Role::Kaprog->value]);

        try {
            app(AssignSupervisor::class)->handle($periodId, $teacherId, [$applicationId]);

            return 'ok';
        } catch (ValidationException) {
            return '422';
        } catch (HttpException $exception) {
            return (string) $exception->getStatusCode();
        }
    };
}

/**
 * M5.2-1: two plots into the same company serialize on the company lock. With
 * the per-teacher ceiling removed, both succeed and the second letter replaces
 * the first.
 */
it('M5.2-1: dua plotting bersamaan sama-sama berhasil dan surat digantikan', function () {
    $this->seed(PermissionSeeder::class);

    $year = AcademicYear::factory()->create(['is_current' => true]);
    $major = Major::factory()->create();
    $classroom = Classroom::factory()->create([
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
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

    $teacher = User::factory()->create();
    $teacher->assignRole(Role::GuruPembimbing->value);
    StaffProfile::factory()->create([
        'user_id' => $teacher->id,
        'nip' => '198001012005011001',
        'rank_title' => 'Penata Muda, III/a',
    ]);
    AcademicStaffAssignment::factory()->create([
        'user_id' => $teacher->id,
        'academic_year_id' => $year->id,
        'major_id' => $major->id,
        'classroom_id' => null,
        'assignment_role' => 'guru',
    ]);

    $principal = User::factory()->create();
    $principal->assignRole(Role::KepalaSekolah->value);
    StaffProfile::factory()->create([
        'user_id' => $principal->id,
        'nip' => '196801011990031001',
        'rank_title' => 'Pembina Utama Muda, IV/c',
    ]);
    $signature = File::factory()->create([
        'disk' => 'local',
        'mime_type' => 'image/png',
        'extension' => 'png',
        'original_name' => 'ttd-kepsek.png',
        'category' => 'ttd_kepsek',
    ]);
    Storage::disk('local')->put(
        $signature->path,
        (string) file_get_contents(resource_path('images/logo-smkn1-kota-bekasi.png')),
    );
    app(SettingsRepository::class)->put('principal_scan_file_id', $signature->id);

    $period = CompanyPeriod::factory()->create([
        'company_id' => Company::factory(),
        'academic_year_id' => $year->id,
        'quota_override' => 20,
    ]);

    $makeApplication = function () use ($year, $classroom, $period): Application {
        $user = User::factory()->create();
        $user->assignRole(Role::Siswa->value);
        $student = Student::factory()->create(['user_id' => $user->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'classroom_id' => $classroom->id,
            'academic_year_id' => $year->id,
        ]);

        return Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'company_period_id' => $period->id,
            'status' => ApplicationStatus::SedangPkl->value,
        ]);
    };

    for ($i = 0; $i < 9; $i++) {
        $application = $makeApplication();
        SupervisorAssignment::factory()->create([
            'application_id' => $application->id,
            'teacher_user_id' => $teacher->id,
            'assigned_by' => $kaprog->id,
        ]);
    }

    $left = $makeApplication();
    $right = $makeApplication();

    $results = Concurrency::run([
        concurrentPlot($period->id, $teacher->id, $left->id, $kaprog->id),
        concurrentPlot($period->id, $teacher->id, $right->id, $kaprog->id),
    ]);

    $counts = array_count_values($results);
    ksort($counts);

    $active = SupervisorAssignment::query()
        ->where('teacher_user_id', $teacher->id)
        ->whereNull('ended_at')
        ->whereHas('application', fn ($query) => $query->where('company_period_id', $period->id))
        ->count();

    expect($counts)->toBe(['ok' => 2])
        ->and($active)->toBe(11)
        ->and(Letter::query()->where('company_period_id', $period->id)->count())->toBe(2)
        ->and(Letter::query()
            ->where('company_period_id', $period->id)
            ->where('status', 'berlaku')
            ->count())->toBe(1);
})->group('concurrency')->group('M5.2-1');
