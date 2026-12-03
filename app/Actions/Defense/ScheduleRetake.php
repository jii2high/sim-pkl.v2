<?php

namespace App\Actions\Defense;

use App\Actions\External\IssueLink;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-38, AC-35, D8: re-sit for a below-threshold grade. The previous attempt
 * stays `completed`; a fresh `scheduled` attempt is appended, and the latest
 * submission is the one that counts at finalisation.
 */
final class ScheduleRetake
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly IssueLink $issue,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int}  $data
     */
    public function handle(DefenseSchedule $schedule, array $data, User $actor): DefenseSchedule
    {
        return DB::transaction(function () use ($schedule, $data, $actor): DefenseSchedule {
            $previous = DefenseSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($previous->status === DefenseStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'schedule' => 'Selesaikan jadwal aktif sebelum menetapkan sidang ulang.',
                ]);
            }

            $startsAt = Carbon::parse('2000-01-01 '.trim($data['starts_at']))->format('H:i:s');
            $endsAt = Carbon::parse('2000-01-01 '.$startsAt)
                ->addMinutes(max(5, $this->settings->int('defense_slot_minutes')))
                ->format('H:i:s');

            $next = DefenseSchedule::query()->create([
                'application_id' => $previous->application_id,
                'examiner_external_person_id' => (int) $data['examiner_external_person_id'],
                'scheduled_date' => $data['scheduled_date'],
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'room' => trim($data['room']),
                'status' => DefenseStatus::Scheduled->value,
                'attempt_no' => $previous->attempt_no + 1,
                'rescheduled_from_id' => $previous->id,
                'scheduled_by' => $actor->id,
            ]);

            $this->ensureLink($next, $actor);

            $next->loadMissing('application');

            $this->notify->dispatch(
                'defense.scheduled',
                $next,
                ['student' => $this->recipients->student($next->application)],
                [
                    'title' => 'Sidang ulang dijadwalkan',
                    'body' => 'Sidang ulang Anda dijadwalkan pada '.$next->scheduled_date->format('d/m/Y').' pukul '.$startsAt.'.',
                    'url' => route('defense.index'),
                ],
            );

            $this->audit->log(
                action: 'defense.retake',
                subjectType: DefenseSchedule::class,
                subjectId: $next->id,
                old: ['previous_id' => $previous->id],
                new: ['attempt_no' => $next->attempt_no],
            );

            return $next;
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
            $this->issue->handle(ExternalLinkKind::Defense, $examiner, $actor, reason: 'Sidang ulang');
        }
    }
}
