<?php

namespace App\Actions\Academic;

use App\Models\AcademicYear;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Locks or unlocks a period (BR-60). A lock only rejects new applications in
 * M3; applications already running are untouched.
 */
final class LockPeriod
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(AcademicYear $year, bool $locked): AcademicYear
    {
        return DB::transaction(function () use ($year, $locked): AcademicYear {
            $old = $year->is_locked;

            if ($old !== $locked) {
                $year->forceFill(['is_locked' => $locked])->save();

                $this->audit->log(
                    action: $locked ? 'academic.period.lock' : 'academic.period.unlock',
                    subjectType: AcademicYear::class,
                    subjectId: $year->id,
                    old: ['is_locked' => $old],
                    new: ['is_locked' => $locked],
                );
            }

            return $year;
        });
    }
}
