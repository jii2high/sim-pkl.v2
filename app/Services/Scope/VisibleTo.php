<?php

namespace App\Services\Scope;

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\AcademicYear;
use App\Models\Application;
use App\Models\Report;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Data-scope seam: the rows the active role may see (TRD §7.2). Lists must pass
 * through this before returning results, including search results (AC-41,
 * AC-59). Sources: academic_staff_assignments (Walas per class; Kaprog and
 * teacher per major), supervisor_assignments, and student ownership.
 */
final class VisibleTo
{
    public function __construct(
        private readonly User $user,
        private readonly Role $role,
    ) {}

    /**
     * Classrooms the active Walas is responsible for.
     *
     * @return list<int>
     */
    public function classroomIds(): array
    {
        if ($this->role !== Role::WaliKelas) {
            return [];
        }

        return $this->assignmentIds('walas', 'classroom_id');
    }

    /**
     * Majors the active Kaprog or supervising teacher is responsible for.
     *
     * @return list<int>
     */
    public function majorIds(): array
    {
        if (! in_array($this->role, [Role::Kaprog, Role::GuruPembimbing], true)) {
            return [];
        }

        $ids = array_merge(
            $this->assignmentIds('kaprog', 'major_id'),
            $this->assignmentIds('guru', 'major_id'),
        );

        $ids = array_values(array_unique($ids));
        sort($ids);

        return $ids;
    }

    /**
     * Majors where the active Kaprog holds a Kaprog assignment. Strictly
     * narrower than `majorIds()`: a major they only supervise in (guru
     * assignment) is excluded, so they can only manage the assessment forms and
     * schemes of their own major.
     *
     * @return list<int>
     */
    public function managedMajorIds(): array
    {
        if ($this->role !== Role::Kaprog) {
            return [];
        }

        $ids = $this->assignmentIds('kaprog', 'major_id');

        sort($ids);

        return $ids;
    }

    /**
     * The student record owned by the active student user, if any.
     */
    public function studentId(): ?int
    {
        if ($this->role !== Role::Siswa) {
            return null;
        }

        $id = Student::query()->where('user_id', $this->user->id)->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Applications the active role may see (M3). A student sees only their own
     * rows; Kaprog narrows by major, Walas by classroom, and a supervising
     * teacher by their active assignments (M5) for the running year.
     *
     * @return Builder<Application>
     */
    public function applications(): Builder
    {
        $studentId = $this->studentId();

        return match ($this->role) {
            Role::Siswa => Application::query()->where('student_id', $studentId ?? 0),
            Role::Kaprog => Application::query()->whereIn('major_id', $this->majorIds()),
            Role::WaliKelas => Application::query()->whereIn('classroom_id', $this->classroomIds()),
            Role::GuruPembimbing => Application::query()->whereIn('id', $this->supervisedApplicationIds()),
            Role::Hubin => Application::query(),
            default => Application::query()->whereKey(0),
        };
    }

    /**
     * Reports the active role may see (M6). A student sees only the report of
     * their own application; Kaprog narrows by major, Walas by classroom, and a
     * supervising teacher by their active assignments. Kepala Sekolah signs
     * every report and Hubin oversees the whole school, so both span all rows.
     *
     * @return Builder<Report>
     */
    public function reports(): Builder
    {
        return match ($this->role) {
            Role::Siswa => Report::query()->whereHas(
                'application',
                fn (Builder $query): Builder => $query->where('student_id', $this->studentId() ?? 0),
            ),
            Role::Kaprog => Report::query()->whereHas(
                'application',
                fn (Builder $query): Builder => $query->whereIn('major_id', $this->majorIds()),
            ),
            Role::WaliKelas => Report::query()->whereHas(
                'application',
                fn (Builder $query): Builder => $query->whereIn('classroom_id', $this->classroomIds()),
            ),
            Role::GuruPembimbing => Report::query()->whereHas(
                'application',
                fn (Builder $query): Builder => $query->whereIn('id', $this->supervisedApplicationIds()),
            ),
            Role::KepalaSekolah, Role::Hubin => Report::query(),
        };
    }

    /**
     * Applications a supervising teacher currently holds (M5): active
     * `supervisor_assignments` for the running academic year.
     *
     * @return list<int>
     */
    public function supervisedApplicationIds(): array
    {
        if ($this->role !== Role::GuruPembimbing) {
            return [];
        }

        $yearId = AcademicYear::query()->where('is_current', true)->value('id');

        if ($yearId === null) {
            return [];
        }

        $ids = SupervisorAssignment::query()
            ->where('teacher_user_id', $this->user->id)
            ->whereNull('ended_at')
            ->whereHas('application', fn (Builder $query): Builder => $query->where('academic_year_id', (int) $yearId))
            ->pluck('application_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        sort($ids);

        return $ids;
    }

    /**
     * Students the active role may open in the student detail screen (M8.3,
     * BR-83). Siswa sees their own record; Walas by class; Kaprog and Guru via
     * applications in their scope; Hubin sees every student.
     *
     * @return Builder<Student>
     */
    public function students(): Builder
    {
        return match ($this->role) {
            Role::Siswa => Student::query()->whereKey($this->studentId() ?? 0),
            Role::WaliKelas => Student::query()->whereHas(
                'enrollments',
                fn (Builder $query): Builder => $query->whereIn('classroom_id', $this->classroomIds()),
            ),
            Role::Kaprog => Student::query()->whereHas(
                'applications',
                fn (Builder $query): Builder => $query->whereIn('major_id', $this->majorIds()),
            ),
            Role::GuruPembimbing => Student::query()->whereHas(
                'applications',
                fn (Builder $query): Builder => $query->whereIn('id', $this->supervisedApplicationIds()),
            ),
            Role::Hubin => Student::query(),
            default => Student::query()->whereKey(0),
        };
    }

    /**
     * Whether the teacher has an active supervision on any application at the
     * company period (BR-48, AC-43). Reads the database directly: the target
     * teacher is not necessarily the actor.
     */
    public function teacherHasActiveAssignmentAtCompanyPeriod(int $teacherId, int $companyPeriodId): bool
    {
        return SupervisorAssignment::query()
            ->where('teacher_user_id', $teacherId)
            ->whereNull('ended_at')
            ->whereHas('application', fn (Builder $query): Builder => $query->where('company_period_id', $companyPeriodId))
            ->exists();
    }

    /**
     * @return list<int>
     */
    private function assignmentIds(string $assignmentRole, string $column): array
    {
        $yearId = AcademicYear::query()->where('is_current', true)->value('id');

        if ($yearId === null) {
            return [];
        }

        $ids = [];

        $rows = AcademicStaffAssignment::query()
            ->where('user_id', $this->user->id)
            ->where('academic_year_id', (int) $yearId)
            ->where('assignment_role', $assignmentRole)
            ->whereNull('ended_at')
            ->whereNotNull($column)
            ->pluck($column);

        foreach ($rows as $id) {
            $ids[] = (int) $id;
        }

        return $ids;
    }
}
