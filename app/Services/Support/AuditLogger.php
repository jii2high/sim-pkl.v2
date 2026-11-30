<?php

namespace App\Services\Support;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

/**
 * Writes the append-only audit row (TRD §19.2). Every caller runs inside the
 * business action's transaction, so a rolled-back action leaves no audit row;
 * the one exception is SetLetterCounter, which records a rejection in its own
 * transaction after the check transaction has finished.
 *
 * The row identifies the actor by user id and active role. Actions run from
 * the console have no user and are marked with user_agent `console`, matching
 * the M1.4-1 convention.
 */
final class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function log(
        string $action,
        string $subjectType,
        ?int $subjectId = null,
        ?array $old = null,
        ?array $new = null,
        ?string $reason = null,
    ): AuditLog {
        $user = Auth::user();
        $runningInConsole = app()->runningInConsole();

        return AuditLog::create([
            'actor_user_id' => $user?->id,
            'active_role' => $user ? session('active_role') : null,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
            'ip_address' => $runningInConsole ? null : request()->ip(),
            'user_agent' => $runningInConsole ? 'console' : request()->userAgent(),
        ]);
    }
}
