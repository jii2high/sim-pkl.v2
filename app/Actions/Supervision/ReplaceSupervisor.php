<?php

namespace App\Actions\Supervision;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\GuidanceEntry;
use App\Models\SupervisorAssignment;
use App\Models\User;
use App\Services\Documents\SupervisorLetterIssuer;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Moves one student from the current supervisor to another (BR-13, AC-25). The
 * guidance history stays and is repointed to the new assignment, so the
 * interaction count never resets. Both pairs are re-issued in the same
 * transaction. The company period row is locked first (the shared anchor) so
 * two replacements cannot interleave.
 */
final class ReplaceSupervisor
{
    public function __construct(
        private readonly SupervisorLetterIssuer $issuer,
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(int $applicationId, int $teacherUserId): SupervisorAssignment
    {
        return DB::transaction(function () use ($applicationId, $teacherUserId): SupervisorAssignment {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $application = Application::query()->lockForUpdate()->findOrFail($applicationId);

            if ($application->status !== ApplicationStatus::SedangPkl) {
                abort(409, 'Ganti guru hanya untuk siswa berstatus sedang PKL.');
            }

            /** @var CompanyPeriod $period */
            $period = CompanyPeriod::query()->lockForUpdate()->findOrFail($application->company_period_id);
            $teacher = User::query()->findOrFail($teacherUserId);

            $current = SupervisorAssignment::query()
                ->where('application_id', $application->id)
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if (! $current instanceof SupervisorAssignment) {
                throw ValidationException::withMessages([
                    'application_id' => 'Pengajuan ini belum memiliki guru pembimbing.',
                ]);
            }

            $oldTeacherId = $current->teacher_user_id;

            if ($oldTeacherId === $teacherUserId) {
                throw ValidationException::withMessages([
                    'teacher_user_id' => 'Guru baru sama dengan guru pembimbing saat ini.',
                ]);
            }

            $currentIds = SupervisorAssignment::query()
                ->where('teacher_user_id', $teacherUserId)
                ->whereNull('ended_at')
                ->whereHas('application', fn ($query) => $query->where('company_period_id', $period->id))
                ->pluck('application_id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $after = count(array_unique(array_merge($currentIds, [$application->id])));

            if ($after > 10) {
                throw ValidationException::withMessages([
                    'teacher_user_id' => "Batas 10 siswa per guru per perusahaan terlampaui ({$after} siswa).",
                ]);
            }

            $now = now();
            $current->forceFill(['ended_at' => $now, 'end_reason' => 'diganti'])->save();

            $next = SupervisorAssignment::create([
                'application_id' => $application->id,
                'teacher_user_id' => $teacherUserId,
                'assigned_by' => $actor->id,
                'starts_at' => $now,
            ]);

            // History moves with the student; the interaction count never resets.
            GuidanceEntry::query()
                ->where('supervisor_assignment_id', $current->id)
                ->update(['supervisor_assignment_id' => $next->id]);

            $this->audit->log(
                action: 'supervision.replaced',
                subjectType: SupervisorAssignment::class,
                subjectId: $next->id,
                old: ['teacher_user_id' => $oldTeacherId, 'assignment_id' => $current->id],
                new: ['teacher_user_id' => $teacherUserId, 'assignment_id' => $next->id],
                reason: 'diganti',
            );

            $this->notify->dispatch(
                'supervision.assigned',
                $application,
                ['student' => $this->recipients->student($application)],
                [
                    'title' => 'Guru pembimbing diganti',
                    'body' => "{$teacher->name} menjadi guru pembimbing PKL kamu.",
                    'url' => route('applications.show', $application->id),
                ],
            );

            $this->notify->dispatch(
                'supervision.assigned',
                $next,
                ['supervisor' => collect([$teacher])],
                [
                    'title' => 'Penugasan pembimbing baru',
                    'body' => 'Kamu menjadi guru pembimbing '.$application->student()->value('nis').'.',
                    'url' => route('surat-tugas.index'),
                ],
            );

            $this->issuer->issue($period->id, $oldTeacherId, $actor);
            $this->issuer->issue($period->id, $teacherUserId, $actor);

            return $next;
        }, 3);
    }
}
