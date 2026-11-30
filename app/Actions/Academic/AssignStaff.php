<?php

namespace App\Actions\Academic;

use App\Models\AcademicStaffAssignment;
use App\Services\Support\AuditLogger;
use App\Services\Support\StaffRoleSync;
use Illuminate\Support\Facades\DB;

/**
 * Assigns a Walas, Kaprog, or teacher and syncs the Spatie role in the same
 * transaction (BR-81, TRD §7.2). Walas is exclusive per class and Kaprog per
 * major, so the previous holder is closed first to satisfy
 * `uq_staff_exclusive_scope`; the displaced user's role is revoked only when
 * they hold no other active assignment of that kind.
 */
final class AssignStaff
{
    /**
     * @var list<string>
     */
    private const EXCLUSIVE = ['walas', 'kaprog'];

    public function __construct(
        private readonly AuditLogger $audit,
        private readonly StaffRoleSync $roles,
    ) {}

    /**
     * @param  array{academic_year_id: int, user_id: int, assignment_role: string, major_id?: int|null, classroom_id?: int|null, starts_at?: string|null}  $data
     */
    public function handle(array $data): AcademicStaffAssignment
    {
        return DB::transaction(function () use ($data): AcademicStaffAssignment {
            $yearId = (int) $data['academic_year_id'];
            $role = (string) $data['assignment_role'];
            $majorId = $role === 'walas' ? null : (int) ($data['major_id'] ?? 0);
            $classroomId = $role === 'walas' ? (int) ($data['classroom_id'] ?? 0) : null;
            $now = now();

            if (in_array($role, self::EXCLUSIVE, true)) {
                $displaced = AcademicStaffAssignment::query()
                    ->where('academic_year_id', $yearId)
                    ->where('assignment_role', $role)
                    ->whereNull('ended_at');

                if ($classroomId !== null) {
                    $displaced->where('classroom_id', $classroomId);
                } else {
                    $displaced->where('major_id', $majorId);
                }

                foreach ($displaced->get() as $previous) {
                    $old = $previous->only(['ended_at']);

                    $previous->forceFill(['ended_at' => $now])->save();

                    $this->audit->log(
                        action: 'academic.staff.end',
                        subjectType: AcademicStaffAssignment::class,
                        subjectId: $previous->id,
                        old: $old,
                        new: ['ended_at' => $now->toIso8601String()],
                        reason: 'Diganti oleh penugasan baru.',
                    );

                    $this->roles->sync((int) $previous->user_id, $role);
                }
            }

            $assignment = AcademicStaffAssignment::create([
                'academic_year_id' => $yearId,
                'user_id' => (int) $data['user_id'],
                'assignment_role' => $role,
                'major_id' => $majorId,
                'classroom_id' => $classroomId,
                'starts_at' => $data['starts_at'] ?? $now,
            ]);

            $this->roles->sync((int) $assignment->user_id, $role);

            $this->audit->log(
                action: 'academic.staff.assign',
                subjectType: AcademicStaffAssignment::class,
                subjectId: $assignment->id,
                old: null,
                new: $assignment->only([
                    'academic_year_id',
                    'user_id',
                    'assignment_role',
                    'major_id',
                    'classroom_id',
                    'starts_at',
                ]),
            );

            return $assignment;
        });
    }
}
