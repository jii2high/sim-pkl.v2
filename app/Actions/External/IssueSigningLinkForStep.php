<?php

namespace App\Actions\External;

use App\Enums\ApprovalStep;
use App\Enums\ExternalLinkKind;
use App\Models\ExternalPerson;
use App\Models\Report;
use App\Models\User;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;

/**
 * When the 5-TTD chain arrives at an external step, the signer gets one link
 * per person covering every report waiting for them (BR-70, AC-52). If the
 * company has no verified signer, Hubin is notified instead.
 */
final class IssueSigningLinkForStep
{
    public function __construct(
        private readonly ExternalSignerResolver $resolver,
        private readonly IssueLink $issue,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(Report $report, ApprovalStep $step, ?User $actor = null, ?string $reason = null): void
    {
        if (! in_array($step, [ApprovalStep::PembimbingIndustri, ApprovalStep::KepalaIndustri], true)) {
            return;
        }

        $person = $this->resolver->forApplication($report->application, $step);

        if (! $person instanceof ExternalPerson || $person->email_verified_at === null) {
            $this->notify->dispatch(
                'signature.external_unverified',
                $report,
                ['hubin' => $this->recipients->hubin()],
                [
                    'title' => 'Penanda tangan industri belum terverifikasi',
                    'body' => 'Rantai 5-TTD tiba di langkah eksternal tetapi signer belum terverifikasi.',
                    'url' => route('tindak-lanjut.index'),
                ],
            );

            return;
        }

        $issuer = $actor
            ?? $this->recipients->majorHead($report->application)->first()
            ?? User::query()->role('kaprog')->orderBy('id')->first();

        if (! $issuer instanceof User) {
            return;
        }

        $this->issue->handle(
            ExternalLinkKind::ReportSigning,
            $person,
            $issuer,
            reason: $reason ?? 'Rantai 5-TTD langkah '.$step->value,
        );
    }
}
