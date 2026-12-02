<?php

namespace App\Actions\External;

use App\Models\ExternalAccessLink;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * BR-49: revoke a link. `ExternalAccess` checks the link on every request, so
 * an active session closes on its next request (M6.3-1).
 */
final class RevokeLink
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(ExternalAccessLink $link, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($link, $actor, $reason): void {
            $locked = ExternalAccessLink::query()->lockForUpdate()->findOrFail($link->id);

            if ($locked->revoked_at !== null) {
                return;
            }

            $locked->forceFill([
                'revoked_at' => now(),
                'revoked_by' => $actor->id,
                'revoke_reason' => $reason ?? 'manual',
            ])->save();

            $this->audit->log(
                action: 'external.link_revoked',
                subjectType: ExternalAccessLink::class,
                subjectId: $locked->id,
                reason: $reason ?? 'manual',
            );
        }, 3);
    }
}
