<?php

namespace App\Actions\Academic;

use App\Models\AcademicStaffAssignment;
use App\Services\Support\AuditLogger;
use App\Services\Support\StaffRoleSync;
use Illuminate\Support\Facades\DB;

/**
 * Ends a staff assignment (BR-81). The Spatie role is revoked only when the
 * user has no other active assignment of the same kind, so a Walas who is also
 * a Kaprog keeps the Kaprog role.
 */
final class EndStaffAssignment
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly StaffRoleSync $roles,
    ) {}

    public function handle(AcademicStaffAssignment $assignment): AcademicStaffAssignment
    {
        return DB::transaction(function () use ($assignment): AcademicStaffAssignment {
            if ($assignment->ended_at !== null) {
                return $assignment;
            }

            $endedAt = now();

            $assignment->forceFill(['ended_at' => $endedAt])->save();

            $this->roles->sync((int) $assignment->user_id, (string) $assignment->assignment_role);

            $this->audit->log(
                action: 'academic.staff.end',
                subjectType: AcademicStaffAssignment::class,
                subjectId: $assignment->id,
                old: ['ended_at' => null],
                new: ['ended_at' => $endedAt->toIso8601String()],
            );

            return $assignment;
        });
    }
}
