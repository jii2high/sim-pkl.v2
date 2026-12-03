<?php

namespace App\Actions\Defense;

use App\Actions\External\IssueLink;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use App\Services\Defense\DefenseConflictFinder;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-77, AC-80: move the active schedule (date, time, room, examiner) and warn
 * on a clash unless acknowledged. The examiner link is reissued when the
 * examiner changes.
 */
final class RescheduleDefense
{
    public function __construct(
        private readonly DefenseConflictFinder $conflicts,
        private readonly SettingsRepository $settings,
        private readonly IssueLink $issue,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int, acknowledge_conflict?: bool}  $data
     */
    public function handle(DefenseSchedule $schedule, array $data, User $actor): DefenseSchedule
    {
        return DB::transaction(function () use ($schedule, $data, $actor): DefenseSchedule {
            $locked = DefenseSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($locked->status !== DefenseStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'schedule' => 'Hanya jadwal aktif yang dapat digeser.',
                ]);
            }

            $startsAt = Carbon::parse('2000-01-01 '.trim($data['starts_at']))->format('H:i:s');
            $endsAt = Carbon::parse('2000-01-01 '.$startsAt)
                ->addMinutes(max(5, $this->settings->int('defense_slot_minutes')))
                ->format('H:i:s');

            if (($data['acknowledge_conflict'] ?? false) !== true) {
                $conflicts = $this->conflicts->find(
                    $data['scheduled_date'],
                    $startsAt,
                    $endsAt,
                    (int) $data['examiner_external_person_id'],
                    trim($data['room']),
                    $locked->id,
                );

                if ($conflicts->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'conflicts' => 'Jadwal bentrok dengan '.$conflicts->count().' sidang lain. Setujui untuk melanjutkan.',
                    ]);
                }
            }

            $oldExaminer = $locked->examiner_external_person_id;

            $locked->fill([
                'examiner_external_person_id' => (int) $data['examiner_external_person_id'],
                'scheduled_date' => $data['scheduled_date'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'room' => trim($data['room']),
            ])->save();

            if ($oldExaminer !== $locked->examiner_external_person_id) {
                $this->ensureLink($locked, $actor);
            }

            $locked->loadMissing('application');

            $this->notify->dispatch(
                'defense.scheduled',
                $locked,
                ['student' => $this->recipients->student($locked->application)],
                [
                    'title' => 'Jadwal sidang berubah',
                    'body' => 'Sidang Anda dijadwalkan ulang pada '.$locked->scheduled_date->format('d/m/Y').' pukul '.$startsAt.'.',
                    'url' => route('defense.index'),
                ],
            );

            $this->audit->log(
                action: 'defense.rescheduled',
                subjectType: DefenseSchedule::class,
                subjectId: $locked->id,
                old: ['examiner_external_person_id' => $oldExaminer],
                new: [
                    'examiner_external_person_id' => $locked->examiner_external_person_id,
                    'scheduled_date' => $data['scheduled_date'],
                    'starts_at' => $startsAt,
                ],
            );

            return $locked;
        }, 3);
    }

    private function ensureLink(DefenseSchedule $schedule, User $actor): void
    {
        $examiner = $schedule->examinerExternalPerson()->first();

        if (! $examiner instanceof ExternalPerson) {
            return;
        }

        $active = ExternalAccessLink::query()
            ->where('purpose', ExternalLinkKind::Defense->value)
            ->where('external_person_id', $examiner->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->exists();

        if (! $active) {
            $this->issue->handle(ExternalLinkKind::Defense, $examiner, $actor, reason: 'Jadwal sidang');
        }
    }
}
