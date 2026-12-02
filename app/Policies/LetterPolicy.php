<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Letter;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may read or download an issued letter (TRD §7.2). Hubin reaches every
 * letter; everybody else goes through the same data scope as applications, so
 * a student sees their own letters and staff see the majors/classes they cover.
 * `digantikan` and `dicabut` letters stay readable: the student needs the
 * history, and the verification page reports the status.
 */
class LetterPolicy extends BasePolicy
{
    public function view(User $actor, Letter $letter): bool
    {
        return $this->inScope($actor, $letter);
    }

    public function download(User $actor, Letter $letter): bool
    {
        return $this->inScope($actor, $letter);
    }

    private function inScope(User $actor, Letter $letter): bool
    {
        $role = $this->activeRole();

        if ($role === null) {
            return false;
        }

        if ($role === Role::Hubin) {
            return true;
        }

        return (new VisibleTo($actor, $role))->applications()
            ->whereHas('letterItems', fn (Builder $query): Builder => $query->where('letter_id', $letter->id))
            ->exists();
    }
}
