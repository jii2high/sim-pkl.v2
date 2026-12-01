<?php

namespace App\Services\Applications;

use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;

/**
 * BR-29 group placement: students approved at the same company period share an
 * introduction-letter group of at most six. The period row is locked so two
 * concurrent approvals cannot both read "5 members" and both create a new
 * group; the generated `open_company_period_id` unique key is the backstop.
 */
final class IntroductionGroupPlacer
{
    public const MAX_MEMBERS = 6;

    public function place(Application $application): IntroductionGroup
    {
        $existing = IntroductionGroupMember::query()
            ->where('application_id', $application->id)
            ->first();

        if ($existing !== null) {
            return $existing->group()->firstOrFail();
        }

        CompanyPeriod::query()
            ->whereKey($application->company_period_id)
            ->lockForUpdate()
            ->firstOrFail();

        $group = IntroductionGroup::query()
            ->where('company_period_id', $application->company_period_id)
            ->whereNull('letter_id')
            ->whereNull('closed_at')
            ->lockForUpdate()
            ->first();

        if ($group !== null) {
            // A consistent read would use the snapshot opened earlier in this
            // transaction, so the second concurrent approval could still see 5
            // members. The locking read sees the committed rows the period lock
            // waited for.
            $memberCount = $group->members()->lockForUpdate()->count();

            if ($memberCount >= self::MAX_MEMBERS) {
                $group->forceFill(['closed_at' => now()])->save();
                $group = null;
            }
        }

        if ($group === null) {
            $group = IntroductionGroup::create([
                'company_period_id' => $application->company_period_id,
                'academic_year_id' => $application->academic_year_id,
            ]);
        }

        IntroductionGroupMember::create([
            'group_id' => $group->id,
            'application_id' => $application->id,
            'joined_at' => now(),
        ]);

        return $group;
    }

    /**
     * A student who cancels before the letter is issued leaves the group. After
     * issuance the membership stays: reissuing is task 4.2's concern.
     */
    public function remove(Application $application): void
    {
        $member = IntroductionGroupMember::query()
            ->where('application_id', $application->id)
            ->first();

        if ($member === null) {
            return;
        }

        if ($member->group?->letter_id !== null) {
            return;
        }

        $member->delete();
    }
}
