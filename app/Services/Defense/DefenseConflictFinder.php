<?php

namespace App\Services\Defense;

use App\Enums\DefenseStatus;
use App\Models\DefenseSchedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * TRD §9.5, BR-77: two scheduled defenses conflict when they share a date and
 * their [starts_at, ends_at) windows overlap, and either the examiner or the
 * room is the same. The Kaprog may still proceed after acknowledging.
 *
 * Students inside one session block (identical date, window, room, and
 * examiner) are panel mates, not a clash, so they are excluded.
 */
final class DefenseConflictFinder
{
    /**
     * @return Collection<int, DefenseSchedule>
     */
    public function find(
        string $date,
        string $startsAt,
        string $endsAt,
        int $examinerId,
        string $room,
        ?int $excludeId = null,
    ): Collection {
        return DefenseSchedule::query()
            ->where('status', DefenseStatus::Scheduled->value)
            ->whereDate('scheduled_date', Carbon::parse($date)->toDateString())
            ->when($excludeId !== null, fn ($query) => $query->whereKeyNot($excludeId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->whereNot(function ($query) use ($startsAt, $endsAt, $examinerId, $room): void {
                $query->where('starts_at', $startsAt)
                    ->where('ends_at', $endsAt)
                    ->where('room', $room)
                    ->where('examiner_external_person_id', $examinerId);
            })
            ->where(function ($query) use ($examinerId, $room): void {
                $query->where('examiner_external_person_id', $examinerId)
                    ->orWhere('room', $room);
            })
            ->with(['application.student.user', 'examinerExternalPerson'])
            ->orderBy('starts_at')
            ->get();
    }
}
