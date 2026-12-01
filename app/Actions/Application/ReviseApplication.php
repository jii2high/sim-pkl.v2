<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * ditolak_kaprog / ditolak_walas → draft so the student can fix the form and
 * submit again (M3 revision loop). The rejection history stays untouched.
 */
final class ReviseApplication
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! in_array($locked->status, [
                ApplicationStatus::DitolakKaprog,
                ApplicationStatus::DitolakWalas,
            ], true)) {
                abort(409, 'Pengajuan ini tidak dalam status ditolak.');
            }

            $from = $locked->status;

            $locked->forceFill(['status' => ApplicationStatus::Draft])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => Auth::id(),
                'actor_role' => (string) session('active_role'),
                'action' => 'revised',
                'status_from' => $from,
                'status_to' => ApplicationStatus::Draft,
            ]);

            $this->audit->log(
                action: 'application.revised',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => $from->value],
                new: ['status' => ApplicationStatus::Draft->value],
            );

            return $locked;
        }, 3);
    }
}
