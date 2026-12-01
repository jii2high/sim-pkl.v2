<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gate 1 rejection (BR-04): the note is mandatory and stays in the history so
 * the student can read it again after revising (AC-20).
 */
final class RejectByKaprog
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, string $note): Application
    {
        return DB::transaction(function () use ($application, $note): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguVerifikasiKaprog) {
                abort(409, 'Pengajuan ini tidak menunggu verifikasi Kaprog.');
            }

            $locked->forceFill(['status' => ApplicationStatus::DitolakKaprog])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'kaprog_rejected',
                'status_from' => ApplicationStatus::MenungguVerifikasiKaprog,
                'status_to' => ApplicationStatus::DitolakKaprog,
                'note' => $note,
            ]);

            $this->audit->log(
                action: 'application.kaprog_rejected',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguVerifikasiKaprog->value],
                new: ['status' => ApplicationStatus::DitolakKaprog->value],
                reason: $note,
            );

            $this->notify->dispatch(
                'application.rejected',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Pengajuan ditolak Kaprog',
                    'body' => $note,
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
