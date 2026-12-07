<?php

namespace App\Actions\Defense;

use App\Actions\External\IssueLink;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Enums\ReportStatus;
use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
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
 * BR-34, BR-35, BR-77, AC-06, AC-80: schedule a defense for a legit report,
 * only when the major's scheme is published. The examiner gets a portal link;
 * an examiner/room clash warns unless the Kaprog acknowledges it.
 */
final class ScheduleDefense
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
    public function handle(Application $application, array $data, User $actor): DefenseSchedule
    {
        return DB::transaction(function () use ($application, $data, $actor): DefenseSchedule {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            return $this->scheduleOne($locked, $data, $actor);
        }, 3);
    }

    /**
     * Schedule one already-locked application into a slot. The caller owns the
     * transaction and the row lock, so the batch action can reuse this per
     * student inside its own transaction.
     *
     * @param  array{scheduled_date: string, starts_at: string, room: string, examiner_external_person_id: int, acknowledge_conflict?: bool}  $data
     */
    public function scheduleOne(Application $application, array $data, User $actor, int $sessionOrder = 0): DefenseSchedule
    {
        $this->assertSchedulable($application, (int) $data['examiner_external_person_id']);

        $startsAt = $this->normalizeTime($data['starts_at']);
        $endsAt = $this->endsAt($startsAt);

        $this->assertNoConflict($data, $startsAt, $endsAt);

        $attemptNo = (int) DefenseSchedule::query()
            ->where('application_id', $application->id)
            ->max('attempt_no') + 1;

        $schedule = DefenseSchedule::query()->create([
            'application_id' => $application->id,
            'examiner_external_person_id' => (int) $data['examiner_external_person_id'],
            'scheduled_date' => $data['scheduled_date'],
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'room' => trim($data['room']),
            'status' => DefenseStatus::Scheduled->value,
            'attempt_no' => $attemptNo,
            'session_order' => $sessionOrder,
            'scheduled_by' => $actor->id,
        ]);

        $this->ensureLink($schedule, $actor);

        $this->notify->dispatch(
            'defense.scheduled',
            $schedule,
            ['student' => $this->recipients->student($application)],
            [
                'title' => 'Jadwal sidang ditetapkan',
                'body' => 'Sidang Anda dijadwalkan pada '.$schedule->scheduled_date->format('d/m/Y').' pukul '.$startsAt.'.',
                'url' => route('defense.index'),
            ],
        );

        $this->audit->log(
            action: 'defense.scheduled',
            subjectType: DefenseSchedule::class,
            subjectId: $schedule->id,
            new: [
                'application_id' => $application->id,
                'attempt_no' => $attemptNo,
                'scheduled_date' => $data['scheduled_date'],
                'starts_at' => $startsAt,
            ],
        );

        return $schedule;
    }

    /**
     * The slot end for a start time, from the `defense_slot_minutes` setting.
     */
    public function endsAt(string $startsAt): string
    {
        return Carbon::parse('2000-01-01 '.$startsAt)
            ->addMinutes(max(5, $this->settings->int('defense_slot_minutes')))
            ->format('H:i:s');
    }

    private function assertSchedulable(Application $application, int $examinerId): void
    {
        $report = $application->report()->first();

        if ($report === null || $report->status !== ReportStatus::Legit) {
            throw ValidationException::withMessages([
                'application' => 'Sidang hanya dapat dijadwalkan untuk laporan yang sudah legit.',
            ]);
        }

        $scheme = GradingScheme::query()
            ->where('major_id', $application->major_id)
            ->where('academic_year_id', $application->academic_year_id)
            ->where('status', 'published')
            ->exists();

        if (! $scheme) {
            throw ValidationException::withMessages([
                'scheme' => 'Skema Penilaian jurusan belum dipublikasikan.',
            ]);
        }

        if (! ExternalPerson::query()->whereKey($examinerId)->exists()) {
            throw ValidationException::withMessages([
                'examiner_external_person_id' => 'Penguji tidak ditemukan.',
            ]);
        }

        if (DefenseSchedule::query()
            ->where('application_id', $application->id)
            ->where('status', DefenseStatus::Scheduled->value)
            ->exists()) {
            abort(409, 'Sudah ada jadwal sidang aktif untuk siswa ini.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertNoConflict(array $data, string $startsAt, string $endsAt): void
    {
        if (($data['acknowledge_conflict'] ?? false) === true) {
            return;
        }

        $conflicts = $this->conflicts->find(
            $data['scheduled_date'],
            $startsAt,
            $endsAt,
            (int) $data['examiner_external_person_id'],
            trim($data['room']),
        );

        if ($conflicts->isEmpty()) {
            return;
        }

        throw ValidationException::withMessages([
            'conflicts' => 'Jadwal bentrok dengan '.$conflicts->count().' sidang lain. Setujui untuk melanjutkan.',
        ]);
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

        if ($active) {
            return;
        }

        $this->issue->handle(
            ExternalLinkKind::Defense,
            $examiner,
            $actor,
            reason: 'Jadwal sidang',
        );
    }

    private function normalizeTime(string $value): string
    {
        return Carbon::parse('2000-01-01 '.trim($value))->format('H:i:s');
    }
}
