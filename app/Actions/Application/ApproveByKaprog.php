<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Signers\ApplicationSignerScope;
use App\Services\Signers\SignerUniquenessGuard;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gate 1 (Kaprog): menunggu_verifikasi_kaprog → menunggu_ttd_walas. The row is
 * locked so two Kaprog cannot approve the same application twice.
 */
final class ApproveByKaprog
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly SignerUniquenessGuard $signers,
        private readonly ApplicationSignerScope $signerScope,
    ) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguVerifikasiKaprog) {
                abort(409, 'Pengajuan ini tidak menunggu verifikasi Kaprog.');
            }

            $this->signers->assertCanSign($this->signerScope, $locked->id, $actor->id);

            $locked->forceFill(['status' => ApplicationStatus::MenungguTtdWalas])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'kaprog_approved',
                'status_from' => ApplicationStatus::MenungguVerifikasiKaprog,
                'status_to' => ApplicationStatus::MenungguTtdWalas,
            ]);

            $this->audit->log(
                action: 'application.kaprog_approved',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguVerifikasiKaprog->value],
                new: ['status' => ApplicationStatus::MenungguTtdWalas->value],
            );

            $this->notify->dispatch(
                'application.major_head_approved',
                $locked,
                [
                    'homeroom' => $this->recipients->homeroom($locked),
                    'student' => $this->recipients->student($locked),
                ],
                [
                    'title' => 'Pengajuan menunggu tanda tanganmu',
                    'body' => 'Kaprog menyetujui pengajuan PKL. Mohon periksa dan tandatangani gate.',
                    'url' => route('gate-ttd.index'),
                ],
            );

            return $locked;
        }, 3);
    }
}
