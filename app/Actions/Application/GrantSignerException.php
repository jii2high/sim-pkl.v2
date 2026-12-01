<?php

namespace App\Actions\Application;

use App\Models\Application;
use App\Models\ApplicationHistory;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * BR-28 exception: Hubin allows one person to sign both gates for one student.
 * The grant is a history row with the signer and the reason (no extra column);
 * `SignerUniquenessGuard` reads it back. The UI belongs to M6.
 */
final class GrantSignerException
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Application $application, User $signer, string $reason): ApplicationHistory
    {
        return DB::transaction(function () use ($application, $signer, $reason): ApplicationHistory {
            $grantedBy = Auth::id();

            $history = ApplicationHistory::create([
                'application_id' => $application->id,
                'actor_user_id' => $grantedBy,
                'actor_role' => (string) session('active_role'),
                'action' => 'signer_exception_granted',
                'metadata' => [
                    'signer_user_id' => $signer->id,
                    'reason' => $reason,
                    'granted_by' => $grantedBy,
                ],
            ]);

            $this->audit->log(
                action: 'application.signer_exception_granted',
                subjectType: Application::class,
                subjectId: $application->id,
                new: [
                    'signer_user_id' => $signer->id,
                    'granted_by' => $grantedBy,
                ],
                reason: $reason,
            );

            return $history;
        }, 3);
    }
}
