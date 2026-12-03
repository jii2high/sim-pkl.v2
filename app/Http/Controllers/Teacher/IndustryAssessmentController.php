<?php

namespace App\Http\Controllers\Teacher;

use App\Actions\Assessment\IssueIndustryAssessmentLink;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\CompanyPeriod;
use App\Models\Major;
use App\Models\User;
use App\Services\Assessment\IndustryAssessmentGroups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-41, BR-42: the Guru Pembimbing industry-assessment screen. Each row is one
 * company period + major group the teacher supervises; the button issues (or
 * reissues) the group's single link once the window is open. Feature D2 keeps
 * the screen Guru-only in M7.
 */
class IndustryAssessmentController extends Controller
{
    public function __construct(private readonly IndustryAssessmentGroups $groups) {}

    public function index(Request $request): Response
    {
        $role = Role::tryFrom((string) session('active_role'));

        abort_unless($role === Role::GuruPembimbing, 403);

        /** @var User $actor */
        $actor = $request->user();

        $keys = $this->groups->scopedApplications($actor, $role)
            ->get(['company_period_id', 'major_id'])
            ->unique(fn (Application $application): string => $application->company_period_id.':'.$application->major_id)
            ->values();

        $groups = [];

        foreach ($keys as $key) {
            $period = CompanyPeriod::query()->with('company')->find($key->company_period_id);
            $major = Major::query()->find($key->major_id);

            if ($period === null || $major === null) {
                continue;
            }

            $members = $this->groups->members($period, $major);
            $form = $this->groups->form($period, $major);
            $assessed = $form === null
                ? 0
                : count(array_intersect(
                    $this->groups->assessedApplicationIds($form->id),
                    $members->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                ));
            $windowStart = $this->groups->windowStart($period, $major);
            $signer = $this->groups->signer($period);
            $link = $this->groups->activeLink($period, $major);

            $groups[] = [
                'company_period_id' => $period->id,
                'company_name' => $period->company?->name,
                'major_id' => $major->id,
                'major_name' => $major->name,
                'student_count' => $members->count(),
                'assessed_count' => $assessed,
                'window_start' => $windowStart?->toDateString(),
                'window_open' => $windowStart !== null && now()->greaterThanOrEqualTo($windowStart),
                'has_form' => $form !== null,
                'form_title' => $form?->title,
                'signer_verified' => $signer !== null && $signer->email_verified_at !== null,
                'has_active_link' => $link !== null,
                'link_expires_at' => $link?->expires_at?->toIso8601String(),
            ];
        }

        return Inertia::render('guru/assessment/index', [
            'groups' => $groups,
            'today' => now()->toDateString(),
        ]);
    }

    public function issue(
        Request $request,
        CompanyPeriod $companyPeriod,
        Major $major,
        IssueIndustryAssessmentLink $issue,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $issue->handle($companyPeriod, $major, $actor);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tautan penilaian industri dikirim ke email pembimbing industri.',
        ]);

        return back();
    }
}
