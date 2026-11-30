<?php

namespace App\Services\Support;

use App\Enums\Role;
use App\Models\AcademicStaffAssignment;
use App\Models\User;

/**
 * Keeps a staff member's Spatie role equal to their active academic assignments
 * (TRD §7.2, BR-81). A role is revoked only when the user has no other active
 * assignment carrying it, so a teacher who is both Walas and Kaprog keeps both.
 */
final class StaffRoleSync
{
    /**
     * @var array<string, string>
     */
    private const ROLE_MAP = [
        'walas' => Role::WaliKelas->value,
        'kaprog' => Role::Kaprog->value,
        'guru' => Role::GuruPembimbing->value,
    ];

    public function sync(int $userId, string $assignmentRole): void
    {
        $role = self::ROLE_MAP[$assignmentRole] ?? null;

        if ($role === null) {
            return;
        }

        $user = User::query()->find($userId);

        if (! $user instanceof User) {
            return;
        }

        $stillAssigned = AcademicStaffAssignment::query()
            ->where('user_id', $userId)
            ->where('assignment_role', $assignmentRole)
            ->whereNull('ended_at')
            ->exists();

        if ($stillAssigned) {
            if (! $user->hasRole($role)) {
                $user->assignRole($role);
            }

            return;
        }

        if ($user->hasRole($role)) {
            $user->removeRole($role);
        }
    }
}
