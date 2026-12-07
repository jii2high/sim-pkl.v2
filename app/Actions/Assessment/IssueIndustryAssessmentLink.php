<?php

namespace App\Actions\Assessment;

use App\Actions\External\IssueLink;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\AssessmentForm;
use App\Models\CompanyPeriod;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Models\User;
use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\External\IssuedLink;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Scope\VisibleTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-40..BR-42: issue (or reissue) the one industry-assessment link for a
 * company period + major. The group must have active members, the window must
 * be open, the published scheme must offer an industry form, and the company
 * must have a verified industry supervisor to receive the link.
 */
final class IssueIndustryAssessmentLink
{
    public function __construct(
        private readonly IndustryAssessmentGroups $groups,
        private readonly IssueLink $issue,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
    ) {}

    public function handle(CompanyPeriod $period, Major $major, User $actor): IssuedLink
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless(in_array($role, [Role::GuruPembimbing, Role::Kaprog], true), 403);

        $this->assertScope($actor, $role, $period, $major);

        $period->loadMissing('company');

        $members = $this->groups->members($period, $major);

        if ($members->isEmpty()) {
            throw ValidationException::withMessages([
                'group' => 'Belum ada siswa aktif pada perusahaan dan jurusan ini.',
            ]);
        }

        $windowStart = $this->groups->windowStart($period, $major);

        if ($windowStart === null) {
            throw ValidationException::withMessages([
                'window' => 'Tanggal selesai PKL kelompok ini belum diisi.',
            ]);
        }

        if (now()->lessThan($windowStart)) {
            throw ValidationException::withMessages([
                'window' => 'Tautan tersedia mulai '.$windowStart->translatedFormat('d F Y').'.',
            ]);
        }

        if (! $this->groups->form($period, $major) instanceof AssessmentForm) {
            throw ValidationException::withMessages([
                'form' => 'Skema terbit belum menetapkan formulir penilaian industri.',
            ]);
        }

        $signer = $this->groups->signer($period);

        if (! $signer instanceof ExternalPerson || $signer->email_verified_at === null) {
            $this->notify->dispatch(
                'signature.external_unverified',
                $period,
                ['hubin' => $this->recipients->hubin()],
                [
                    'title' => 'Pembimbing industri belum terverifikasi',
                    'body' => 'Tautan penilaian industri tidak dapat diterbitkan sebelum pembimbing industri diverifikasi Hubin.',
                    'url' => route('tindak-lanjut.index'),
                ],
            );

            throw ValidationException::withMessages([
                'signer' => 'Pembimbing industri perusahaan ini belum terverifikasi. Minta Hubin memverifikasi terlebih dahulu.',
            ]);
        }

        return DB::transaction(fn (): IssuedLink => $this->issue->handle(
            ExternalLinkKind::IndustryAssessment,
            $signer,
            $actor,
            $period,
            $major,
            reason: 'Penilaian industri '.$period->company->name.' · '.$major->name,
        ));
    }

    private function assertScope(User $actor, Role $role, CompanyPeriod $period, Major $major): void
    {
        if ($role === Role::Kaprog) {
            abort_unless(
                in_array($major->id, (new VisibleTo($actor, $role))->managedMajorIds(), true),
                404,
            );

            return;
        }

        $supervised = (new VisibleTo($actor, $role))->supervisedApplicationIds();

        abort_unless(
            $supervised !== [] && $this->groups
                ->scopedApplications($actor, $role)
                ->where('company_period_id', $period->id)
                ->where('major_id', $major->id)
                ->exists(),
            404,
        );
    }
}
