<?php

namespace App\Actions\Company;

use App\Enums\LetterStatus;
use App\Enums\LetterType;
use App\Models\Application;
use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalAccessLink;
use App\Models\IntroductionGroup;
use App\Models\Letter;
use App\Models\User;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Merges a duplicate company into the one that is kept (BR-54, M2.3-1): moves
 * the period, applications, letters, introduction groups, external links, and
 * signer contacts, then marks the source as merged. Both companies are locked
 * for the transaction so two merges cannot interleave.
 *
 * Same-year collisions are resolved in favour of the kept company: a duplicate
 * active supervision letter is revoked, a competing open introduction group is
 * closed, and a stale active assessment link is revoked.
 */
final class MergeCompanies
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Company $source, Company $target, User $actor): Company
    {
        if ($source->is($target)) {
            throw ValidationException::withMessages([
                'target_company_id' => 'Perusahaan yang digabung harus berbeda dari perusahaan tujuan.',
            ]);
        }

        if ($source->merged_at !== null) {
            throw ValidationException::withMessages([
                'source_company_id' => 'Perusahaan ini sudah pernah digabung.',
            ]);
        }

        if ($target->merged_at !== null) {
            throw ValidationException::withMessages([
                'target_company_id' => 'Perusahaan tujuan sudah pernah digabung.',
            ]);
        }

        return DB::transaction(function () use ($source, $target, $actor): Company {
            $source = Company::query()->lockForUpdate()->findOrFail($source->id);
            $target = Company::query()->lockForUpdate()->findOrFail($target->id);

            $moved = ['applications' => 0, 'letters' => 0, 'groups' => 0, 'links' => 0, 'contacts' => 0];

            $periods = CompanyPeriod::query()
                ->where('company_id', $source->id)
                ->lockForUpdate()
                ->get();

            foreach ($periods as $period) {
                $targetPeriod = CompanyPeriod::query()
                    ->where('company_id', $target->id)
                    ->where('academic_year_id', $period->academic_year_id)
                    ->lockForUpdate()
                    ->first();

                if ($targetPeriod === null) {
                    $period->forceFill(['company_id' => $target->id])->save();

                    continue;
                }

                $moved['applications'] += $this->moveApplications($period, $targetPeriod);
                $moved['letters'] += $this->moveLetters($period, $targetPeriod);
                $moved['groups'] += $this->moveGroups($period, $targetPeriod);
                $moved['links'] += $this->moveLinks($period, $targetPeriod);

                $period->delete();
            }

            $moved['contacts'] = $this->moveContacts($source, $target);

            $source->forceFill([
                'merged_into_company_id' => $target->id,
                'merged_at' => now(),
                'merged_by' => $actor->id,
                'is_active' => false,
            ])->save();

            $this->audit->log(
                action: 'company.merge',
                subjectType: Company::class,
                subjectId: $source->id,
                old: ['merged_into_company_id' => null, 'is_active' => true],
                new: ['merged_into_company_id' => $target->id] + $moved,
            );

            return $target;
        });
    }

    private function moveApplications(CompanyPeriod $from, CompanyPeriod $to): int
    {
        return Application::query()
            ->where('company_period_id', $from->id)
            ->update(['company_period_id' => $to->id]);
    }

    private function moveLetters(CompanyPeriod $from, CompanyPeriod $to): int
    {
        $count = 0;

        $letters = Letter::query()->where('company_period_id', $from->id)->get();

        foreach ($letters as $letter) {
            if ($this->supervisionCollides($letter, $to)) {
                $letter->forceFill([
                    'status' => 'dicabut',
                    'status_reason' => 'Digabung ke perusahaan lain (BR-54).',
                ])->save();

                continue;
            }

            $letter->forceFill(['company_period_id' => $to->id])->save();
            $count++;
        }

        return $count;
    }

    private function supervisionCollides(Letter $letter, CompanyPeriod $to): bool
    {
        if ($letter->letter_type !== LetterType::TugasPembimbing || $letter->status !== LetterStatus::Berlaku) {
            return false;
        }

        return Letter::query()
            ->where('company_period_id', $to->id)
            ->where('letter_type', LetterType::TugasPembimbing->value)
            ->where('status', LetterStatus::Berlaku->value)
            ->where('supervisor_user_id', $letter->supervisor_user_id)
            ->exists();
    }

    private function moveGroups(CompanyPeriod $from, CompanyPeriod $to): int
    {
        $count = 0;

        $groups = IntroductionGroup::query()->where('company_period_id', $from->id)->get();

        foreach ($groups as $group) {
            $isOpen = $group->letter_id === null && $group->closed_at === null;

            if ($isOpen && $this->hasOpenGroup($to)) {
                $group->forceFill(['closed_at' => now()])->save();
            }

            $group->forceFill([
                'company_period_id' => $to->id,
                'academic_year_id' => $to->academic_year_id,
            ])->save();

            $count++;
        }

        return $count;
    }

    private function hasOpenGroup(CompanyPeriod $period): bool
    {
        return IntroductionGroup::query()
            ->where('company_period_id', $period->id)
            ->whereNull('letter_id')
            ->whereNull('closed_at')
            ->exists();
    }

    private function moveLinks(CompanyPeriod $from, CompanyPeriod $to): int
    {
        $count = 0;

        $links = ExternalAccessLink::query()->where('company_period_id', $from->id)->get();

        foreach ($links as $link) {
            if ($link->revoked_at === null && $this->activeLinkCollides($link, $to)) {
                $link->forceFill([
                    'revoked_at' => now(),
                    'revoke_reason' => 'merge',
                ])->save();
            }

            $link->forceFill(['company_period_id' => $to->id])->save();
            $count++;
        }

        return $count;
    }

    private function activeLinkCollides(ExternalAccessLink $link, CompanyPeriod $to): bool
    {
        return ExternalAccessLink::query()
            ->where('company_period_id', $to->id)
            ->where('purpose', $link->purpose)
            ->where('major_id', $link->major_id)
            ->whereNull('revoked_at')
            ->exists();
    }

    private function moveContacts(Company $source, Company $target): int
    {
        $count = 0;

        $contacts = CompanyContact::query()->where('company_id', $source->id)->get();

        foreach ($contacts as $contact) {
            if ($contact->ended_at === null && $this->activeContactExists($target, $contact->contact_role)) {
                $contact->forceFill(['ended_at' => now()])->save();

                continue;
            }

            if ($this->duplicateContactExists($target, $contact)) {
                $contact->delete();

                continue;
            }

            $contact->forceFill(['company_id' => $target->id])->save();
            $count++;
        }

        return $count;
    }

    private function activeContactExists(Company $target, string $role): bool
    {
        return CompanyContact::query()
            ->where('company_id', $target->id)
            ->where('contact_role', $role)
            ->whereNull('ended_at')
            ->exists();
    }

    private function duplicateContactExists(Company $target, CompanyContact $contact): bool
    {
        return CompanyContact::query()
            ->where('company_id', $target->id)
            ->where('external_person_id', $contact->external_person_id)
            ->where('contact_role', $contact->contact_role)
            ->where('starts_at', $contact->starts_at)
            ->exists();
    }
}
