<?php

namespace App\Actions\Defense;

use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * BR-34, BR-77, AC-06, AC-80: schedule several students into one defense
 * session (date + time + room + examiner) in a single transaction. The slot is
 * shared, so the clash is checked once per student through ScheduleDefense; the
 * new students are session mates, not clashes (DefenseConflictFinder).
 */
final class ScheduleDefenseSession
{
    public function __construct(private readonly ScheduleDefense $schedule) {}

    /**
     * @param  list<int>  $applicationIds
     * @param  array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int, acknowledge_conflict?: bool}  $data
     * @return Collection<int, DefenseSchedule>
     */
    public function handle(array $applicationIds, array $data, User $actor): Collection
    {
        return DB::transaction(function () use ($applicationIds, $data, $actor): Collection {
            $applications = Application::query()
                ->whereIn('id', $applicationIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($applications->count() !== count(array_unique($applicationIds))) {
                abort(404);
            }

            $order = $this->nextSessionOrder($data);
            $created = collect();

            foreach ($applications as $application) {
                $created->push(
                    $this->schedule->scheduleOne($application, $data, $actor, $order),
                );

                $order++;
            }

            return $created;
        }, 3);
    }

    /**
     * The first `session_order` for the target slot, so adding students to an
     * existing session appends after everyone already there.
     *
     * @param  array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int}  $data
     */
    private function nextSessionOrder(array $data): int
    {
        $startsAt = Carbon::parse('2000-01-01 '.trim($data['starts_at']))->format('H:i:s');

        $max = DefenseSchedule::query()
            ->where('scheduled_date', Carbon::parse($data['scheduled_date'])->toDateString())
            ->where('starts_at', $startsAt)
            ->where('ends_at', $this->schedule->endsAt($startsAt))
            ->where('room', trim($data['room']))
            ->where('examiner_external_person_id', (int) $data['examiner_external_person_id'])
            ->max('session_order');

        return $max === null ? 0 : (int) $max + 1;
    }
}
