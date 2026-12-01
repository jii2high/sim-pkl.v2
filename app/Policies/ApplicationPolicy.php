<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\Application;
use App\Models\User;
use App\Services\Scope\VisibleTo;

/**
 * Data scope for applications (TRD §7.2). A student owns their rows; Kaprog
 * reaches their majors and Walas their classrooms. `VisibleTo` is the single
 * source of that scope, so a list and a single-object check cannot drift.
 */
class ApplicationPolicy extends BasePolicy
{
    public function viewAny(User $actor): bool
    {
        return in_array(
            $this->activeRole(),
            [Role::Siswa, Role::Kaprog, Role::WaliKelas],
            true,
        );
    }

    public function create(User $actor): bool
    {
        $role = $this->activeRole();

        return $role === Role::Siswa
            && (new VisibleTo($actor, $role))->studentId() !== null;
    }

    public function view(User $actor, Application $application): bool
    {
        return $this->inScope($actor, $application);
    }

    public function cancel(User $actor, Application $application): bool
    {
        return $this->inScope($actor, $application);
    }

    public function revise(User $actor, Application $application): bool
    {
        return $this->inScope($actor, $application);
    }

    public function verify(User $actor, Application $application): bool
    {
        return $this->approveByKaprog($actor, $application);
    }

    public function approveByKaprog(User $actor, Application $application): bool
    {
        return $this->activeRole() === Role::Kaprog
            && $this->inScope($actor, $application)
            && $application->status === ApplicationStatus::MenungguVerifikasiKaprog;
    }

    public function rejectByKaprog(User $actor, Application $application): bool
    {
        return $this->approveByKaprog($actor, $application);
    }

    public function approveByWalas(User $actor, Application $application): bool
    {
        return $this->activeRole() === Role::WaliKelas
            && $this->inScope($actor, $application)
            && $application->status === ApplicationStatus::MenungguTtdWalas;
    }

    public function rejectByWalas(User $actor, Application $application): bool
    {
        return $this->approveByWalas($actor, $application);
    }

    private function inScope(User $actor, Application $application): bool
    {
        $role = $this->activeRole();

        if ($role === null) {
            return false;
        }

        return (new VisibleTo($actor, $role))->applications()
            ->whereKey($application->id)
            ->exists();
    }
}
