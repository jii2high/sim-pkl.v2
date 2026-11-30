<?php

namespace App\Services\Scope;

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\Student;
use App\Models\User;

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
     * @return list<int>
     */
    private function assignmentIds(string $assignmentRole, string $column): array
    {
        $ids = [];

        $rows = AcademicStaffAssignment::query()
            ->where('user_id', $this->user->id)
            ->where('assignment_role', $assignmentRole)
            ->whereNotNull($column)
            ->pluck($column);

        foreach ($rows as $id) {
            $ids[] = (int) $id;
        }

        return $ids;
    }
}
