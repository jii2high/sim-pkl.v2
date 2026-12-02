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
 * menunggu_balasan_perusahaan → rejected (PRD §5). The company refused the
 * student; an optional note travels to the student (AC-24 context).
 */
final class RejectByCompany
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Application $application, ?string $note = null): Application
    {
        return DB::transaction(function () use ($application, $note): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguBalasanPerusahaan) {
                abort(409, 'Pengajuan ini tidak menunggu balasan perusahaan.');
            }

            $locked->forceFill(['status' => ApplicationStatus::Rejected])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'rejected_by_company',
                'status_from' => ApplicationStatus::MenungguBalasanPerusahaan,
                'status_to' => ApplicationStatus::Rejected,
                'note' => $note,
            ]);

            $this->audit->log(
                action: 'application.rejected_by_company',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguBalasanPerusahaan->value],
                new: ['status' => ApplicationStatus::Rejected->value],
                reason: $note,
            );

            $this->notify->dispatch(
                'application.company_response',
                $locked,
                ['student' => $this->recipients->student($locked)],
                [
                    'title' => 'Ditolak perusahaan',
                    'body' => $note ?: 'Perusahaan tidak menerima pengajuan PKL kamu.',
                    'url' => route('applications.show', $locked->id),
                ],
            );

            return $locked;
        }, 3);
    }
}
