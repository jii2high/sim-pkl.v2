<?php

namespace App\Actions\Defense;

use App\Enums\DefenseStatus;
use App\Models\DefenseSchedule;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-36, D8: a student who did not attend gets a replacement schedule. The old
 * row is archived as `absent`; the new row is the next attempt and is linked to
 * it through `rescheduled_from_id`.
 */
final class MarkAbsent
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{scheduled_date?: string, starts_at?: string, room?: string, examiner_external_person_id?: int}  $data
     */
    public function handle(DefenseSchedule $schedule, array $data, User $actor): DefenseSchedule
    {
        return DB::transaction(function () use ($schedule, $data, $actor): DefenseSchedule {
            $old = DefenseSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($old->status !== DefenseStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'schedule' => 'Hanya jadwal aktif yang dapat ditandai tidak hadir.',
                ]);
            }

            $old->fill(['status' => DefenseStatus::Absent->value])->save();

            $startsAt = isset($data['starts_at']) && $data['starts_at'] !== ''
                ? Carbon::parse('2000-01-01 '.trim($data['starts_at']))->format('H:i:s')
                : $old->starts_at;

            $next = DefenseSchedule::query()->create([
                'application_id' => $old->application_id,
                'examiner_external_person_id' => (int) ($data['examiner_external_person_id'] ?? $old->examiner_external_person_id),
                'scheduled_date' => $data['scheduled_date'] ?? $old->scheduled_date->toDateString(),
                'starts_at' => $startsAt,
                'ends_at' => $old->ends_at,
                'room' => trim((string) ($data['room'] ?? $old->room)),
                'status' => DefenseStatus::Scheduled->value,
                'attempt_no' => $old->attempt_no + 1,
                'rescheduled_from_id' => $old->id,
                'scheduled_by' => $actor->id,
            ]);

            $this->audit->log(
                action: 'defense.absent',
                subjectType: DefenseSchedule::class,
                subjectId: $old->id,
                new: ['replacement_id' => $next->id, 'attempt_no' => $next->attempt_no],
            );

            return $next;
        }, 3);
    }
}
