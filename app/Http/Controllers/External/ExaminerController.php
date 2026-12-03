<?php

namespace App\Http\Controllers\External;

use App\Actions\Defense\SubmitDefenseScore;
use App\Actions\External\EndExternalSession;
use App\Enums\AssessorType;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Defense\SubmitDefenseScoreRequest;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Models\ReportVersion;
use App\Services\Assessment\SchemeForms;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-35, AC-51, M7.4-1: the examiner portal. Only the link's examiner may open
 * a schedule (others get a uniform 404); after the last score the session ends.
 */
class ExaminerController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $link = $this->link($request);

        abort_unless($link instanceof ExternalAccessLink, 404);

        $schedules = DefenseSchedule::query()
            ->where('examiner_external_person_id', $link->external_person_id)
            ->with(['application.student.user', 'application.companyPeriod.company'])
            ->orderBy('scheduled_date')
            ->orderBy('starts_at')
            ->get();

        if ($schedules->isEmpty()) {
            return redirect()->route('external.finished');
        }

        $items = $schedules->map(fn (DefenseSchedule $schedule): array => [
            'id' => $schedule->id,
            'student' => $schedule->application->student->user->name,
            'company' => $schedule->application->companyPeriod->company->name,
            'scheduled_date' => $schedule->scheduled_date->toDateString(),
            'starts_at' => substr($schedule->starts_at, 0, 5),
            'room' => $schedule->room,
            'status' => $schedule->status->value,
            'scored' => AssessmentSubmission::query()
                ->where('defense_schedule_id', $schedule->id)
                ->where('assessor_type', AssessorType::Defense->value)
                ->whereNotNull('locked_at')
                ->exists(),
        ])->values()->all();

        return Inertia::render('portal/examiner/index', [
            'person' => $link->externalPerson?->full_name,
            'items' => $items,
        ]);
    }

    public function show(
        Request $request,
        DefenseSchedule $schedule,
        SchemeForms $schemes,
    ): Response|RedirectResponse {
        $link = $this->link($request);

        $this->assertAssigned($link, $schedule);

        $schedule->loadMissing(['application.student.user', 'application.companyPeriod.company', 'application.report']);

        $form = $schemes->forAssessorType(
            $schedule->application->major_id,
            $schedule->application->academic_year_id,
            AssessorType::Defense,
        );

        if (! $form instanceof AssessmentForm) {
            return redirect()->route('external.finished');
        }

        $form->load('sections.items');

        return Inertia::render('portal/examiner/form', [
            'schedule' => [
                'id' => $schedule->id,
                'scheduled_date' => $schedule->scheduled_date->toDateString(),
                'starts_at' => substr($schedule->starts_at, 0, 5),
                'room' => $schedule->room,
            ],
            'student' => [
                'name' => $schedule->application->student->user->name,
                'company' => $schedule->application->companyPeriod->company->name,
            ],
            'report_url' => $this->reportUrl($schedule),
            'form' => [
                'id' => $form->id,
                'title' => $form->title,
                'uses_time_allocation' => $form->uses_time_allocation,
                'sections' => $form->sections
                    ->sortBy('sort_order')
                    ->values()
                    ->map(fn ($section): array => [
                        'id' => $section->id,
                        'title' => $section->title,
                        'description' => $section->description,
                        'items' => $section->items
                            ->sortBy('sort_order')
                            ->values()
                            ->map(fn ($item): array => [
                                'id' => $item->id,
                                'label' => $item->label,
                                'description' => $item->description,
                            ])
                            ->all(),
                    ])
                    ->all(),
            ],
        ]);
    }

    public function submit(
        SubmitDefenseScoreRequest $request,
        DefenseSchedule $schedule,
        SubmitDefenseScore $submit,
        EndExternalSession $end,
    ): RedirectResponse {
        $link = $this->link($request);

        $this->assertAssigned($link, $schedule);

        $data = $request->validated();

        $scores = [];

        foreach ((array) ($data['scores'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $scores[] = [
                'item_id' => (int) ($row['item_id'] ?? 0),
                'score' => (string) ($row['score'] ?? ''),
                'time_allocation' => $row['time_allocation'] ?? null,
            ];
        }

        $submit->handle($link, $schedule, $scores);

        $next = DefenseSchedule::query()
            ->where('examiner_external_person_id', $link->external_person_id)
            ->where('status', DefenseStatus::Scheduled->value)
            ->whereDoesntHave('submissions', fn ($query) => $query->whereNotNull('locked_at'))
            ->orderBy('scheduled_date')
            ->orderBy('starts_at')
            ->first();

        if ($next instanceof DefenseSchedule) {
            return redirect()->route('external.examiner.show', ['schedule' => $next->id]);
        }

        $end->handle();

        return redirect()->route('external.finished');
    }

    private function link(Request $request): ?ExternalAccessLink
    {
        $link = $request->attributes->get('external_link');

        return $link instanceof ExternalAccessLink && $link->purpose === ExternalLinkKind::Defense
            ? $link
            : null;
    }

    private function assertAssigned(?ExternalAccessLink $link, DefenseSchedule $schedule): void
    {
        abort_unless($link instanceof ExternalAccessLink, 404);
        abort_unless($schedule->examiner_external_person_id === $link->external_person_id, 404);
    }

    private function reportUrl(DefenseSchedule $schedule): ?string
    {
        $report = $schedule->application->report;

        if ($report === null) {
            return null;
        }

        $version = ReportVersion::query()
            ->where('report_id', $report->id)
            ->with('file')
            ->orderByDesc('version_no')
            ->first();

        if ($version === null || $version->file === null) {
            return null;
        }

        return route('external.defense-report-file', ['uuid' => $version->file->uuid]);
    }
}
