<?php

namespace App\Services\Notifications;

use App\Models\AcademicStaffAssignment;
use App\Models\Application;
use App\Models\Student;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Resolves the PRD §8 audiences of an application to users. The notification
 * matrix names the audience; only the action knows which records that audience
 * points at (TRD §12.1).
 */
final class ApplicationRecipients
{
    /**
     * Active Kaprog users of the application's major in its academic year.
     *
     * @return Collection<int, User>
     */
    public function majorHead(Application $application): Collection
    {
        return $this->assignedUsers(
            $application->academic_year_id,
            'kaprog',
            'major_id',
            $application->major_id,
        );
    }

    /**
     * Active Walas of the application's classroom.
     *
     * @return Collection<int, User>
     */
    public function homeroom(Application $application): Collection
    {
        return $this->assignedUsers(
            $application->academic_year_id,
            'walas',
            'classroom_id',
            $application->classroom_id,
        );
    }

    /**
     * The student account that owns the application.
     *
     * @return Collection<int, User>
     */
    public function student(Application $application): Collection
    {
        $userId = Student::query()
            ->whereKey($application->student_id)
            ->value('user_id');

        if ($userId === null) {
            return collect();
        }

        return User::query()
            ->whereKey((int) $userId)
            ->where('is_active', true)
            ->get();
    }

    /**
     * Active supervisor (guru pembimbing) users of the application (M5).
     *
     * @return Collection<int, User>
     */
    public function supervisor(Application $application): Collection
    {
        $userIds = SupervisorAssignment::query()
            ->where('application_id', $application->id)
            ->whereNull('ended_at')
            ->pluck('teacher_user_id');

        return User::query()
            ->whereIn('id', $userIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function assignedUsers(
        int $academicYearId,
        string $assignmentRole,
        string $scopeColumn,
        int $scopeId,
    ): Collection {
        $userIds = AcademicStaffAssignment::query()
            ->where('academic_year_id', $academicYearId)
            ->where('assignment_role', $assignmentRole)
            ->where($scopeColumn, $scopeId)
            ->whereNull('ended_at')
            ->pluck('user_id');

        return User::query()
            ->whereIn('id', $userIds)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
