<?php

namespace Tests\Feature\Monitoring\Concerns;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Classroom;
use App\Models\Company;
use App\Models\CompanyPeriod;
use App\Models\Major;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;

/**
 * Builds two majors and two homeroom classes with their Walas, a Kaprog, a
 * supervising teacher, and a Hubin, so the M8.3 monitoring and scope tests can
 * create applications at any stage. Requires `PermissionSeeder`.
 */
trait BuildsMonitoringWorld
{
    /**
     * @return array<string, mixed>
     */
    protected function monitoringWorld(): array
    {
        $year = AcademicYear::factory()->create(['is_current' => true]);
        $majorA = Major::factory()->create(['code' => 'PPLG', 'name' => 'Pengembangan Perangkat Lunak']);
        $majorB = Major::factory()->create(['code' => 'DKV', 'name' => 'Desain Komunikasi Visual']);

        $classA = Classroom::factory()->create(['academic_year_id' => $year->id, 'major_id' => $majorA->id, 'name' => 'XI-PPLG-1']);
        $classB = Classroom::factory()->create(['academic_year_id' => $year->id, 'major_id' => $majorB->id, 'name' => 'XI-DKV-1']);

        $walasA = $this->monitoringStaff($year, Role::WaliKelas, 'walas', classroomId: $classA->id);
        $walasB = $this->monitoringStaff($year, Role::WaliKelas, 'walas', classroomId: $classB->id);
        $kaprogA = $this->monitoringStaff($year, Role::Kaprog, 'kaprog', majorId: $majorA->id);
        $teacherA = $this->monitoringStaff($year, Role::GuruPembimbing, 'guru', majorId: $majorA->id);

        $hubin = User::factory()->create(['name' => 'Hubin Uji']);
        $hubin->assignRole(Role::Hubin->value);

        $periodA = CompanyPeriod::factory()->create([
            'company_id' => Company::factory()->create(['name' => 'PT A']),
            'academic_year_id' => $year->id,
        ]);
        $periodB = CompanyPeriod::factory()->create([
            'company_id' => Company::factory()->create(['name' => 'PT B']),
            'academic_year_id' => $year->id,
        ]);

        return compact(
            'year', 'majorA', 'majorB', 'classA', 'classB',
            'walasA', 'walasB', 'kaprogA', 'teacherA', 'hubin',
            'periodA', 'periodB',
        );
    }

    private function monitoringStaff(
        AcademicYear $year,
        Role $role,
        string $assignmentRole,
        ?int $majorId = null,
        ?int $classroomId = null,
        ?string $name = null,
    ): User {
        $user = User::factory()->create($name === null ? [] : ['name' => $name]);
        $user->assignRole($role->value);

        AcademicStaffAssignment::factory()->create([
            'user_id' => $user->id,
            'academic_year_id' => $year->id,
            'major_id' => $majorId,
            'classroom_id' => $classroomId,
            'assignment_role' => $assignmentRole,
        ]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $world
     * @param  array<string, mixed>  $overrides
     */
    protected function monitoringApplication(
        array $world,
        Classroom $classroom,
        ApplicationStatus $status,
        string $studentName = 'Siswa Uji',
        array $overrides = [],
    ): Application {
        $studentUser = User::factory()->create(['name' => $studentName]);
        $studentUser->assignRole(Role::Siswa->value);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'classroom_id' => $classroom->id,
            'academic_year_id' => $world['year']->id,
        ]);

        return Application::factory()->create([
            'student_enrollment_id' => $enrollment->id,
            'company_period_id' => $world['periodA']->id,
            'status' => $status->value,
            ...$overrides,
        ]);
    }
}
