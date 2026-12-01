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
 * Gate 2 rejection (BR-04): same note rules as Gate 1.
 */
final class RejectByWalas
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

            if ($locked->status !== ApplicationStatus::MenungguTtdWalas) {
                abort(409, 'Pengajuan ini tidak menunggu tanda tangan Wali Kelas.');
            }

            $locked->forceFill(['status' => ApplicationStatus::DitolakWalas])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'walas_rejected',
                'status_from' => ApplicationStatus::MenungguTtdWalas,
                'status_to' => ApplicationStatus::DitolakWalas,
                'note' => $note,
            ]);

            $this->audit->log(
                action: 'application.walas_rejected',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguTtdWalas->value],
                new: ['status' => ApplicationStatus::DitolakWalas->value],
                reason: $note,
            );

            $this->notify->dispatch(
                'application.rejected',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Pengajuan ditolak Wali Kelas',
                    'body' => $note,
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
