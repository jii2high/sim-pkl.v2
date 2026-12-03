<?php

namespace App\Actions\Defense;

use App\Actions\Assessment\LockForm;
use App\Enums\AssessorType;
use App\Enums\DefenseStatus;
use App\Enums\ExternalLinkKind;
use App\Models\AssessmentForm;
use App\Models\AssessmentScore;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalAccessLink;
use App\Services\Assessment\SchemeForms;
use App\Services\Assessment\ScoreRows;
use App\Services\Grading\GradeCalculator;
use App\Services\Notifications\ApplicationRecipients;
use App\Services\Notifications\NotifyEvent;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-35, BR-37, AC-07, M7.4-1: one examiner submits one immutable score for one
 * schedule. The examiner in the link must match the schedule, and a submission
 * already present is rejected until the Kaprog unlocks it (7.5).
 */
final class SubmitDefenseScore
{
    public function __construct(
        private readonly SchemeForms $schemes,
        private readonly ScoreRows $rows,
        private readonly GradeCalculator $calculator,
        private readonly LockForm $lockForm,
        private readonly NotifyEvent $notify,
        private readonly ApplicationRecipients $recipients,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  list<array{item_id: int, score: int|float|string, time_allocation?: int|float|string|null}>  $scores
     */
    public function handle(ExternalAccessLink $link, DefenseSchedule $schedule, array $scores): AssessmentSubmission
    {
        abort_unless($link->purpose === ExternalLinkKind::Defense, 404);

        $schedule->loadMissing('application');

        abort_unless(
            $schedule->examiner_external_person_id === $link->external_person_id,
            404,
        );

        $application = $schedule->application;

        $form = $this->schemes->forAssessorType(
            $application->major_id,
            $application->academic_year_id,
            AssessorType::Defense,
        );

        if (! $form instanceof AssessmentForm) {
            throw ValidationException::withMessages([
                'scores' => 'Formulir penilaian sidang belum tersedia.',
            ]);
        }

        return DB::transaction(function () use ($schedule, $application, $link, $form, $scores): AssessmentSubmission {
            $locked = DefenseSchedule::query()->lockForUpdate()->findOrFail($schedule->id);

            if ($locked->status !== DefenseStatus::Scheduled) {
                throw ValidationException::withMessages([
                    'schedule' => 'Jadwal sidang ini sudah tidak aktif.',
                ]);
            }

            $existing = AssessmentSubmission::query()
                ->where('form_id', $form->id)
                ->where('application_id', $application->id)
                ->where('defense_schedule_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof AssessmentSubmission && $existing->locked_at !== null) {
                throw ValidationException::withMessages([
                    'scores' => 'Nilai sidang ini sudah dikirim dan terkunci.',
                ]);
            }

            $rows = $this->rows->resolve($form, $scores);

            $componentScore = $this->calculator->componentAverage(
                array_map(fn (array $row): string => $row['score'], $rows),
            );

            if ($existing instanceof AssessmentSubmission) {
                $existing->scores()->delete();
                $existing->fill([
                    'external_access_link_id' => $link->id,
                    'component_score' => (string) $componentScore,
                    'submitted_at' => now(),
                    'locked_at' => now(),
                ])->save();
                $submission = $existing;
            } else {
                $submission = AssessmentSubmission::query()->create([
                    'form_id' => $form->id,
                    'application_id' => $application->id,
                    'assessor_type' => AssessorType::Defense->value,
                    'defense_schedule_id' => $locked->id,
                    'external_person_id' => $link->external_person_id,
                    'external_access_link_id' => $link->id,
                    'component_score' => (string) $componentScore,
                    'submitted_at' => now(),
                    'locked_at' => now(),
                ]);
            }

            foreach ($rows as $row) {
                AssessmentScore::query()->create([
                    'submission_id' => $submission->id,
                    'form_id' => $form->id,
                    'item_id' => $row['item_id'],
                    'score' => $row['score'],
                    'time_allocation' => $row['time_allocation'],
                ]);
            }

            $locked->fill(['status' => DefenseStatus::Completed->value])->save();

            $this->lockForm->handle($form);

            $application->loadMissing('student.user');

            $this->notify->dispatch(
                'defense.score_submitted',
                $submission,
                ['major_head' => $this->recipients->majorHead($application)],
                [
                    'title' => 'Nilai sidang masuk',
                    'body' => 'Penguji telah mengirim nilai sidang untuk '.$application->student->user->name.'.',
                    'url' => route('defense.index', ['tab' => 'nilai']),
                ],
            );

            $this->audit->log(
                action: 'assessment.defense_submitted',
                subjectType: AssessmentSubmission::class,
                subjectId: $submission->id,
                new: [
                    'application_id' => $application->id,
                    'defense_schedule_id' => $locked->id,
                    'component_score' => (string) $submission->component_score,
                ],
            );

            return $submission;
        }, 3);
    }
}
