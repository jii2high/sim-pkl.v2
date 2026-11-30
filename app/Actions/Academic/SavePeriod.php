<?php

namespace App\Actions\Academic;

use App\Models\AcademicYear;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates an academic year, which is also the PKL period (TRD §6.4).
 * Turning `is_current` on releases the flag from every other row inside the
 * same transaction so the unique `current_slot` index always holds.
 */
final class SavePeriod
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{code: string, name: string, starts_on: string, ends_on: string, is_locked?: bool, is_current?: bool}  $data
     */
    public function handle(array $data, ?AcademicYear $year = null): AcademicYear
    {
        return DB::transaction(function () use ($data, $year): AcademicYear {
            $old = $year?->only(['code', 'name', 'starts_on', 'ends_on', 'is_locked', 'is_current']);
            $becameCurrent = array_key_exists('is_current', $data)
                ? (bool) $data['is_current']
                : (bool) ($year->is_current ?? false);
            $staysLocked = array_key_exists('is_locked', $data)
                ? (bool) $data['is_locked']
                : (bool) ($year->is_locked ?? false);

            if ($becameCurrent) {
                $release = AcademicYear::query()->where('is_current', true);

                if ($year instanceof AcademicYear && $year->exists) {
                    $release->where('id', '!=', $year->id);
                }

                $release->update(['is_current' => false]);
            }

            $year ??= new AcademicYear;
            $year->fill([
                'code' => (string) $data['code'],
                'name' => (string) $data['name'],
                'starts_on' => (string) $data['starts_on'],
                'ends_on' => (string) $data['ends_on'],
                'is_locked' => $staysLocked,
                'is_current' => $becameCurrent,
            ])->save();

            $this->audit->log(
                action: $old === null ? 'academic.period.create' : 'academic.period.update',
                subjectType: AcademicYear::class,
                subjectId: $year->id,
                old: $old,
                new: $year->only(['code', 'name', 'starts_on', 'ends_on', 'is_locked', 'is_current']),
            );

            return $year;
        });
    }
}
