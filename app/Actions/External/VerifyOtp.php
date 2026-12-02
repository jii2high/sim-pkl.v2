<?php

namespace App\Actions\External;

use App\Models\ExternalAccessChallenge;
use App\Models\ExternalAccessLink;
use App\Services\External\ExternalSession;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * BR-49, AC-28, AC-81: verify the OTP. A wrong code increments the attempt
 * counter; reaching `settings.otp_max_attempts` revokes the link (`otp_gagal`).
 */
final class VerifyOtp
{
    public function __construct(
        private readonly ExternalSession $session,
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(ExternalAccessLink $link, string $code): bool
    {
        return DB::transaction(function () use ($link, $code): bool {
            $locked = ExternalAccessLink::query()->lockForUpdate()->findOrFail($link->id);

            if (! $locked->isUsable()) {
                return false;
            }

            $challenge = ExternalAccessChallenge::query()
                ->where('link_id', $locked->id)
                ->whereNull('consumed_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if (! $challenge instanceof ExternalAccessChallenge || $challenge->expires_at->isPast()) {
                return false;
            }

            $max = max(1, $this->settings->int('otp_max_attempts'));

            if ($challenge->attempts >= $max) {
                $this->revoke($locked, 'otp_gagal');

                return false;
            }

            if (! Hash::check($code, $challenge->code_hash)) {
                $challenge->forceFill(['attempts' => $challenge->attempts + 1])->save();

                if ($challenge->attempts >= $max) {
                    $this->revoke($locked, 'otp_gagal');
                }

                return false;
            }

            $challenge->forceFill(['consumed_at' => now()])->save();
            $this->session->start($locked);

            $this->audit->log(
                action: 'external.otp_verified',
                subjectType: ExternalAccessLink::class,
                subjectId: $locked->id,
            );

            return true;
        }, 3);
    }

    private function revoke(ExternalAccessLink $link, string $reason): void
    {
        $link->forceFill([
            'revoked_at' => now(),
            'revoke_reason' => $reason,
        ])->save();

        $this->session->clear();

        $this->audit->log(
            action: 'external.link_revoked',
            subjectType: ExternalAccessLink::class,
            subjectId: $link->id,
            reason: $reason,
        );
    }
}
