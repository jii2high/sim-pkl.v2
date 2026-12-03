<?php

namespace App\Actions\Assessment;

use App\Enums\ApplicationStatus;
use App\Enums\AssessorType;
use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentScore;
use App\Models\AssessmentSubmission;
use App\Models\ExternalAccessLink;
use App\Services\Assessment\IndustryAssessmentGroups;
use App\Services\Assessment\ScoreRows;
use App\Services\Grading\GradeCalculator;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-43, BR-45, BR-97: one immutable industry submission per student. Every
 * scored item is required, attendance and notes are stored only when the form
 * enables them, and the component score is the mean of the item scores. The
 * form locks on the first submission.
 */
final class SubmitIndustryAssessment
{
    public function __construct(
        private readonly IndustryAssessmentGroups $groups,
        private readonly ScoreRows $rows,
        private readonly GradeCalculator $calculator,
        private readonly LockForm $lockForm,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{item_id: int, score: int|float|string, time_allocation?: int|float|string|null}>  $scores
     */
    public function handle(
        ExternalAccessLink $link,
        Application $application,
        array $scores,
        ?int $sickCount = null,
        ?int $permitCount = null,
        ?int $absentCount = null,
        ?string $notes = null,
    ): AssessmentSubmission {
        $link->loadMissing(['companyPeriod', 'major', 'externalPerson']);

        $period = $link->companyPeriod;
        $major = $link->major;

        abort_unless($period !== null && $major !== null, 404);

        abort_unless(
            $application->company_period_id === $period->id
                && $application->major_id === $major->id
                && $application->status === ApplicationStatus::SedangPkl,
            404,
        );

        $form = $this->groups->form($period, $major);

        if (! $form instanceof AssessmentForm) {
            throw ValidationException::withMessages([
                'scores' => 'Formulir penilaian industri belum tersedia.',
            ]);
        }

        return DB::transaction(function () use (
            $form,
            $application,
            $link,
            $scores,
            $sickCount,
            $permitCount,
            $absentCount,
            $notes,
        ): AssessmentSubmission {
            $existing = AssessmentSubmission::query()
                ->where('form_id', $form->id)
                ->where('application_id', $application->id)
                ->whereNull('defense_schedule_id')
                ->lockForUpdate()
                ->first();

            if ($existing instanceof AssessmentSubmission) {
                throw ValidationException::withMessages([
                    'scores' => 'Penilaian untuk siswa ini sudah dikirim dan terkunci.',
                ]);
            }

            $rows = $this->rows->resolve($form, $scores);

            $componentScore = $this->calculator->componentAverage(
                array_map(fn (array $row): string => $row['score'], $rows),
            );

            $submission = AssessmentSubmission::query()->create([
                'form_id' => $form->id,
                'application_id' => $application->id,
                'assessor_type' => AssessorType::Industry->value,
                'defense_schedule_id' => null,
                'external_person_id' => $link->external_person_id,
                'external_access_link_id' => $link->id,
                'component_score' => (string) $componentScore,
                'notes' => $form->has_notes ? $this->nullable($notes) : null,
                'sick_count' => $form->has_attendance ? $sickCount : null,
                'permit_count' => $form->has_attendance ? $permitCount : null,
                'absent_count' => $form->has_attendance ? $absentCount : null,
                'submitted_at' => now(),
                'locked_at' => now(),
            ]);

            foreach ($rows as $row) {
                AssessmentScore::query()->create([
                    'submission_id' => $submission->id,
                    'form_id' => $form->id,
                    'item_id' => $row['item_id'],
                    'score' => $row['score'],
                    'time_allocation' => $row['time_allocation'],
                ]);
            }

            $this->lockForm->handle($form);

            $this->audit->log(
                action: 'assessment.industry_submitted',
                subjectType: AssessmentSubmission::class,
                subjectId: $submission->id,
                new: [
                    'application_id' => $application->id,
                    'form_id' => $form->id,
                    'component_score' => (string) $submission->component_score,
                ],
            );

            return $submission;
        }, 3);
    }

    private function nullable(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
