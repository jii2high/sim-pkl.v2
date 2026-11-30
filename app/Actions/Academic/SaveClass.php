<?php

namespace App\Actions\Academic;

use App\Models\Classroom;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a classroom for one academic year and major (BR-81).
 * Uniqueness of (year, major, name) is enforced by the database.
 */
final class SaveClass
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{academic_year_id: int, major_id: int, name: string, grade_level?: int|null, is_active?: bool}  $data
     */
    public function handle(array $data, ?Classroom $classroom = null): Classroom
    {
        return DB::transaction(function () use ($data, $classroom): Classroom {
            $old = $classroom?->only(['academic_year_id', 'major_id', 'name', 'grade_level', 'is_active']);
            $isActive = array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : ($classroom->is_active ?? true);

            $classroom ??= new Classroom;
            $classroom->fill([
                'academic_year_id' => (int) $data['academic_year_id'],
                'major_id' => (int) $data['major_id'],
                'name' => (string) $data['name'],
                'grade_level' => $data['grade_level'] ?? null,
                'is_active' => $isActive,
            ])->save();

            $this->audit->log(
                action: $old === null ? 'academic.class.create' : 'academic.class.update',
                subjectType: Classroom::class,
                subjectId: $classroom->id,
                old: $old,
                new: $classroom->only(['academic_year_id', 'major_id', 'name', 'grade_level', 'is_active']),
            );

            return $classroom;
        });
    }
}
