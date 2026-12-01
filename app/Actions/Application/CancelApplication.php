<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Applications\IntroductionGroupPlacer;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Cancels an application before the placement starts (PRD §5). Task 3.3 adds
 * the introduction-group removal; nothing else changes.
 */
final class CancelApplication
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly IntroductionGroupPlacer $groups,
    ) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! in_array(ApplicationStatus::Dibatalkan, $locked->status->allowedTransitions(), true)) {
                abort(409, 'Pengajuan ini tidak dapat dibatalkan pada status sekarang.');
            }

            $from = $locked->status;

            $locked->forceFill(['status' => ApplicationStatus::Dibatalkan])->save();

            $this->groups->remove($locked);

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => Auth::id(),
                'actor_role' => (string) session('active_role'),
                'action' => 'cancelled',
                'status_from' => $from,
                'status_to' => ApplicationStatus::Dibatalkan,
            ]);

            $this->audit->log(
                action: 'application.cancelled',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => $from->value],
                new: ['status' => ApplicationStatus::Dibatalkan->value],
            );

            return $locked;
        }, 3);
    }
}
