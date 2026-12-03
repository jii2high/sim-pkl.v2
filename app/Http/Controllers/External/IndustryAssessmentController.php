<?php

namespace App\Http\Controllers\External;

use App\Actions\Assessment\SubmitIndustryAssessment;
use App\Enums\ExternalLinkKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\SubmitIndustryAssessmentRequest;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\ExternalAccessLink;
use App\Services\Assessment\IndustryAssessmentGroups;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * BR-40, BR-43, BR-97: the external industry matrix. It shows every active
 * student of the link's company period + major who has no submission yet, and
 * writes one immutable submission per student. Attendance and notes fields
 * follow the form options.
 */
class IndustryAssessmentController extends Controller
{
    public function __construct(private readonly IndustryAssessmentGroups $groups) {}

    public function index(Request $request): Response|RedirectResponse
    {
        $link = $this->link($request);

        abort_unless($link instanceof ExternalAccessLink, 404);

        $link->loadMissing(['companyPeriod.company', 'major', 'externalPerson']);

        $period = $link->companyPeriod;
        $major = $link->major;

        abort_unless($period !== null && $major !== null, 404);

        $form = $this->groups->form($period, $major);

        if (! $form instanceof AssessmentForm) {
            return redirect()->route('external.finished');
        }

        $assessed = $this->groups->assessedApplicationIds($form->id);

        $students = $this->groups->members($period, $major)
            ->reject(fn (Application $application): bool => in_array($application->id, $assessed, true))
            ->values();

        if ($students->isEmpty()) {
            return redirect()->route('external.finished');
        }

        $form->load('sections.items');

        return Inertia::render('portal/industry-assessment/index', [
            'person' => $link->externalPerson?->full_name,
            'company' => $period->company?->name,
            'major' => $major->name,
            'form' => [
                'id' => $form->id,
                'title' => $form->title,
                'uses_time_allocation' => $form->uses_time_allocation,
                'has_attendance' => $form->has_attendance,
                'has_notes' => $form->has_notes,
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
            'students' => $students->map(fn (Application $application): array => [
                'application_id' => $application->id,
                'name' => $application->student?->user?->name,
                'nis' => $application->student?->nis,
                'classroom' => $application->classroom?->name,
            ])->all(),
        ]);
    }

    public function submit(
        SubmitIndustryAssessmentRequest $request,
        int $application,
        SubmitIndustryAssessment $submit,
    ): RedirectResponse {
        $link = $this->link($request);

        abort_unless($link instanceof ExternalAccessLink, 404);

        $model = Application::query()->findOrFail($application);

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

        $submit->handle(
            $link,
            $model,
            $scores,
            $this->integerOrNull($data['sick_count'] ?? null),
            $this->integerOrNull($data['permit_count'] ?? null),
            $this->integerOrNull($data['absent_count'] ?? null),
            is_string($data['notes'] ?? null) ? $data['notes'] : null,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Penilaian siswa tersimpan dan terkunci.',
        ]);

        return redirect()->route('external.industry-assessment');
    }

    private function link(Request $request): ?ExternalAccessLink
    {
        $link = $request->attributes->get('external_link');

        return $link instanceof ExternalAccessLink && $link->purpose === ExternalLinkKind::IndustryAssessment
            ? $link
            : null;
    }

    private function integerOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
