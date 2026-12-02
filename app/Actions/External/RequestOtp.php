<?php

namespace App\Actions\External;

use App\Models\ExternalAccessChallenge;
use App\Models\ExternalAccessLink;
use App\Notifications\MailNotification;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * BR-49: a 6-digit OTP hashed into `external_access_challenges`, valid for
 * `settings.otp_minutes`, sent to the signer's email.
 */
final class RequestOtp
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(ExternalAccessLink $link): void
    {
        DB::transaction(function () use ($link): void {
            $code = (string) random_int(100000, 999999);

            ExternalAccessChallenge::query()->create([
                'link_id' => $link->id,
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(max(1, $this->settings->int('otp_minutes'))),
            ]);

            Notification::route('mail', $link->externalPerson->email)->notify(
                (new MailNotification(
                    'external.otp',
                    'Kode OTP Portal SIM PKL',
                    'Kode OTP Anda: '.$code.'. Jangan bagikan kode ini kepada siapa pun.',
                    null,
                ))->onQueue('critical'),
            );

            $this->audit->log(
                action: 'external.otp_requested',
                subjectType: ExternalAccessLink::class,
                subjectId: $link->id,
            );
        }, 3);
    }
}
