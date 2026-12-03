<?php

namespace App\Services\Assessment;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorType;
use App\Enums\ExternalLinkKind;
use App\Enums\Role;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\CompanyContact;
use App\Models\CompanyPeriod;
use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\Major;
use App\Models\User;
use App\Services\Scope\VisibleTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * BR-40..BR-43: one industry-assessment group is (company period + major). The
 * group's members are every application still `sedang_pkl` there, whatever the
 * supervising teacher; the window opens H-1 month before the latest PKL end
 * date, and the matrix uses the published scheme's industry form.
 */
final class IndustryAssessmentGroups
{
    private const WINDOW_DAYS = 30;

    public function __construct(private readonly SchemeForms $schemes) {}

    /**
     * The applications an actor may act on (BR-41): a Kaprog sees their majors,
     * a teacher sees the applications they currently supervise.
     *
     * @return Builder<Application>
     */
    public function scopedApplications(User $actor, Role $role): Builder
    {
        $scope = new VisibleTo($actor, $role);

        return match ($role) {
            Role::Kaprog => Application::query()
                ->where('status', ApplicationStatus::SedangPkl->value)
                ->whereIn('major_id', $scope->majorIds()),
            Role::GuruPembimbing => Application::query()
                ->where('status', ApplicationStatus::SedangPkl->value)
                ->whereIn('id', $scope->supervisedApplicationIds()),
            default => Application::query()->whereKey(0),
        };
    }

    /**
     * BR-40: all active members of the group, regardless of teacher.
     *
     * @return Collection<int, Application>
     */
    public function members(CompanyPeriod $period, Major $major): Collection
    {
        return Application::query()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->where('company_period_id', $period->id)
            ->where('major_id', $major->id)
            ->with(['student.user', 'classroom'])
            ->get()
            ->sortBy(fn (Application $application): string => $application->student->user->name)
            ->values();
    }

    /**
     * BR-42: the window opens 30 days before the latest PKL end date in the
     * group, at 00:00 WIB. Null when the group has no end date yet.
     */
    public function windowStart(CompanyPeriod $period, Major $major): ?Carbon
    {
        $latest = Application::query()
            ->where('status', ApplicationStatus::SedangPkl->value)
            ->where('company_period_id', $period->id)
            ->where('major_id', $major->id)
            ->max('end_date');

        if ($latest === null) {
            return null;
        }

        return Carbon::parse($latest)->subDays(self::WINDOW_DAYS)->startOfDay();
    }

    public function windowOpen(CompanyPeriod $period, Major $major, ?Carbon $now = null): bool
    {
        $start = $this->windowStart($period, $major);

        return $start !== null && ($now ?? now())->greaterThanOrEqualTo($start);
    }

    /**
     * D3: the industry form is the published scheme's component whose form is
     * `industry`. The scheme scope is the company period's academic year.
     */
    public function form(CompanyPeriod $period, Major $major): ?AssessmentForm
    {
        return $this->schemes->forAssessorType(
            $major->id,
            $period->academic_year_id,
            AssessorType::Industry,
        );
    }

    /**
     * The active `pembimbing_industri` contact of the company, whether verified
     * or not; callers decide whether verification is required.
     */
    public function signer(CompanyPeriod $period): ?ExternalPerson
    {
        return CompanyContact::query()
            ->where('company_id', $period->company_id)
            ->where('contact_role', 'pembimbing_industri')
            ->whereNull('ended_at')
            ->with('externalPerson')
            ->first()
            ?->externalPerson;
    }

    public function activeLink(CompanyPeriod $period, Major $major): ?ExternalAccessLink
    {
        return ExternalAccessLink::query()
            ->where('purpose', ExternalLinkKind::IndustryAssessment->value)
            ->where('company_period_id', $period->id)
            ->where('major_id', $major->id)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();
    }

    public function hasActiveLink(CompanyPeriod $period, Major $major): bool
    {
        return $this->activeLink($period, $major) instanceof ExternalAccessLink;
    }

    /**
     * Applications in the group that already have an industry submission for
     * the given form (BR-43: those stay locked, the matrix hides them).
     *
     * @return list<int>
     */
    public function assessedApplicationIds(int $formId): array
    {
        return array_values(
            Application::query()
                ->whereHas('assessmentSubmissions', fn (Builder $query): Builder => $query
                    ->where('form_id', $formId)
                    ->where('assessor_type', AssessorType::Industry->value))
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all(),
        );
    }
}
