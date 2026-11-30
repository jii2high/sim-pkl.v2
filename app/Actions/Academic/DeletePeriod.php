<?php

namespace App\Actions\Academic;

use App\Models\AcademicYear;
use App\Services\Support\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an unused period (BR-60). Every child table uses RESTRICT, so a period
 * that still has classrooms, enrollments, staff, companies, or letters refuses
 * deletion; the audit row is rolled back with the failed delete.
 */
final class DeletePeriod
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @throws ValidationException
     */
    public function handle(AcademicYear $year): void
    {
        try {
            DB::transaction(function () use ($year): void {
                $this->audit->log(
                    action: 'academic.period.delete',
                    subjectType: AcademicYear::class,
                    subjectId: $year->id,
                    old: $year->only(['code', 'name', 'starts_on', 'ends_on', 'is_locked', 'is_current']),
                    new: null,
                );

                $year->delete();
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1451) {
                throw ValidationException::withMessages([
                    'period' => 'Periode punya data terkait sehingga tidak dapat dihapus.',
                ]);
            }

            throw $exception;
        }
    }
}
