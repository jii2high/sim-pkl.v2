<?php

namespace App\Actions\External;

use App\Enums\ExternalLinkKind;
use App\Models\CompanyPeriod;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Models\User;
use App\Notifications\MailNotification;
use App\Services\External\IssuedLink;
use App\Services\Settings\SettingsRepository;
use App\Services\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * BR-49, AC-27, M6.3-2: issue (or reissue) the one active link for a target.
 * The target row is locked so two concurrent issuances serialise and only one
 * active link survives; the previous link is revoked in the same transaction.
 */
final class IssueLink
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(
        ExternalLinkKind $kind,
        ExternalPerson $person,
        User $actor,
        ?CompanyPeriod $period = null,
        ?Major $major = null,
        ?string $reason = null,
    ): IssuedLink {
        return DB::transaction(function () use ($kind, $person, $actor, $period, $major, $reason): IssuedLink {
            // Serialise issuances for the same target (KT-01 row lock).
            ExternalPerson::query()->lockForUpdate()->findOrFail($person->id);

            if ($kind === ExternalLinkKind::IndustryAssessment) {
                if (! $period instanceof CompanyPeriod || ! $major instanceof Major) {
                    throw ValidationException::withMessages([
                        'purpose' => 'Tautan penilaian industri membutuhkan periode dan jurusan.',
                    ]);
                }

                CompanyPeriod::query()->lockForUpdate()->findOrFail($period->id);

                $this->revokeActive($kind, $person, $period, $major, $actor, $reason);
            } else {
                $this->revokeActive($kind, $person, null, null, $actor, $reason);
            }

            $token = Str::random(48);

            $link = ExternalAccessLink::query()->create([
                'purpose' => $kind,
                'external_person_id' => $person->id,
                'company_period_id' => $kind === ExternalLinkKind::IndustryAssessment ? $period->id : null,
                'major_id' => $kind === ExternalLinkKind::IndustryAssessment ? $major->id : null,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(max(1, $this->settings->int('external_link_days'))),
                'created_by' => $actor->id,
            ]);

            $this->audit->log(
                action: 'external.link_issued',
                subjectType: ExternalAccessLink::class,
                subjectId: $link->id,
                new: [
                    'purpose' => $kind->value,
                    'external_person_id' => $person->id,
                ],
                reason: $reason,
            );

            $this->email($person, $kind, $token);

            return new IssuedLink($link, $token);
        }, 3);
    }

    private function revokeActive(
        ExternalLinkKind $kind,
        ExternalPerson $person,
        ?CompanyPeriod $period,
        ?Major $major,
        User $actor,
        ?string $reason,
    ): void {
        ExternalAccessLink::query()
            ->where('purpose', $kind->value)
            ->where('external_person_id', $person->id)
            ->when(
                $kind === ExternalLinkKind::IndustryAssessment,
                fn (Builder $query): Builder => $query
                    ->where('company_period_id', $period?->id)
                    ->where('major_id', $major?->id),
            )
            ->whereNull('revoked_at')
            ->update([
                'revoked_at' => now(),
                'revoked_by' => $actor->id,
                'revoke_reason' => $reason ?? 'reissued',
            ]);
    }

    private function email(ExternalPerson $person, ExternalLinkKind $kind, string $token): void
    {
        $url = url('/e/'.$token);

        Notification::route('mail', $person->email)->notify(
            (new MailNotification(
                'external.link',
                'Tautan Portal SIM PKL',
                'Buka tautan portal PKL berikut untuk melanjutkan ('.$kind->value.').',
                $url,
            ))->onQueue('critical'),
        );
    }
}
