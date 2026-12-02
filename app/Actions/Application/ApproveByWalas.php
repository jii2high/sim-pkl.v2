<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Services\Applications\IntroductionGroupPlacer;
use App\Services\Signers\ApplicationSignerScope;
use App\Services\Signers\SignerUniquenessGuard;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Gate 2 (Walas): menunggu_ttd_walas → menunggu_surat_pengantar. No
 * notification row exists for this event in the PRD §8 matrix.
 */
final class ApproveByWalas
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SignerUniquenessGuard $signers,
        private readonly ApplicationSignerScope $signerScope,
        private readonly IntroductionGroupPlacer $groups,
    ) {}

    public function handle(Application $application): Application
    {
        return DB::transaction(function () use ($application): Application {
            $actor = Auth::user();
            abort_if($actor === null, 403);

            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if ($locked->status !== ApplicationStatus::MenungguTtdWalas) {
                abort(409, 'Pengajuan ini tidak menunggu tanda tangan Wali Kelas.');
            }

            $this->signers->assertCanSign($this->signerScope, $locked->id, $actor->id);

            $locked->forceFill(['status' => ApplicationStatus::MenungguSuratPengantar])->save();

            ApplicationHistory::create([
                'application_id' => $locked->id,
                'actor_user_id' => $actor->id,
                'actor_role' => (string) session('active_role'),
                'action' => 'walas_approved',
                'status_from' => ApplicationStatus::MenungguTtdWalas,
                'status_to' => ApplicationStatus::MenungguSuratPengantar,
            ]);

            $this->groups->place($locked);

            $this->audit->log(
                action: 'application.walas_approved',
                subjectType: Application::class,
                subjectId: $locked->id,
                old: ['status' => ApplicationStatus::MenungguTtdWalas->value],
                new: ['status' => ApplicationStatus::MenungguSuratPengantar->value],
            );

            return $locked;
        }, 3);
    }
}
