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
 * menunggu_balasan_perusahaan → tidak_ada_balasan (PRD §5). Kaprog closes an
 * application the company never answered.
 */
final class MarkNoReply
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguBalasanPerusahaan) {
                abort(409, 'Pengajuan ini tidak menunggu balasan perusahaan.');
            }

            $locked->forceFill(['status' => ApplicationStatus::TidakAdaBalasan])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'no_reply',
                'status_from' => ApplicationStatus::MenungguBalasanPerusahaan,
                'status_to' => ApplicationStatus::TidakAdaBalasan,
            ]);

            $this->audit->log(
                action: 'application.no_reply',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguBalasanPerusahaan->value],
                new: ['status' => ApplicationStatus::TidakAdaBalasan->value],
            );

            $this->notify->dispatch(
                'application.company_response',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Tidak ada balasan perusahaan',
                    'body' => 'Perusahaan tidak membalas pengajuan. Pengajuan ditutup; kamu dapat mengajukan ulang.',
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
