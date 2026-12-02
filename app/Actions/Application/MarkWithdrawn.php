<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\FinalGrade;
use App\Models\GuidanceEntry;
use App\Models\SupervisorAssignment;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * sedang_pkl → withdrawn (PRD §5, BR-06). In the same transaction the active
 * assignments end, guidance is archived, and the quota recalculates because it
 * is counted from status. Blocked once the final grade is released (AC-23).
 */
final class MarkWithdrawn
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, string $reason): Application
    {
        $reason = trim($reason);

        if (mb_strlen($reason) < 10) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan mundur wajib diisi minimal 10 karakter.',
            ]);
        }

        return DB::transaction(function () use ($application, $reason): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::SedangPkl) {
                abort(409, 'Hanya pengajuan berstatus sedang PKL yang dapat ditandai mundur.');
            }

            $released = FinalGrade::query()
                ->where('application_id', $locked->id)
                ->where('is_current', true)
                ->whereNotNull('released_at')
                ->exists();

            if ($released) {
                throw ValidationException::withMessages([
                    'reason' => 'Nilai akhir sudah dirilis; siswa tidak dapat ditandai mundur.',
                ]);
            }

            $now = now();

            GuidanceEntry::query()
                ->where('application_id', $locked->id)
                ->whereNull('archived_at')
                ->update(['archived_at' => $now]);

            SupervisorAssignment::query()
                ->where('application_id', $locked->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => $now, 'end_reason' => 'mundur']);

            $locked->forceFill([
                'status' => ApplicationStatus::Withdrawn,
                'withdrawn_at' => $now,
                'withdrawn_by' => $actor->id,
                'withdrawn_reason' => $reason,
            ])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'withdrawn',
                'status_from' => ApplicationStatus::SedangPkl,
                'status_to' => ApplicationStatus::Withdrawn,
                'note' => $reason,
            ]);

            $this->audit->log(
                action: 'application.withdrawn',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::SedangPkl->value],
                new: ['status' => ApplicationStatus::Withdrawn->value],
                reason: $reason,
            );

            $this->notify->dispatch(
                'student.withdrawn',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Ditandai mundur',
                    'body' => $reason,
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
