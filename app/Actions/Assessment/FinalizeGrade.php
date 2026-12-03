<?php

namespace App\Actions\Assessment;

use App\Enums\AssessorType;
use App\Models\Application;
use App\Models\AssessmentSubmission;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use App\Models\User;
use App\Services\Grading\GradeCalculator;
use App\Services\Support\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * BR-47, AC-38, AC-39, M7.5-1: compute the final grade from the published
 * scheme. Missing components block finalisation with a list; re-finalising
 * replaces the current grade (which then needs a fresh release).
 */
final class FinalizeGrade
{
    public function __construct(
        private readonly GradeCalculator $calculator,
        private readonly AuditLogger $audit,
    ) {}

    public function handle(Application $application, User $actor): FinalGrade
    {
        return DB::transaction(function () use ($application, $actor): FinalGrade {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            $scheme = GradingScheme::query()
                ->where('major_id', $locked->major_id)
                ->where('academic_year_id', $locked->academic_year_id)
                ->where('status', 'published')
                ->lockForUpdate()
                ->first();

            if (! $scheme instanceof GradingScheme) {
                throw ValidationException::withMessages([
                    'scheme' => 'Skema Penilaian jurusan belum dipublikasikan.',
                ]);
            }

            $components = $scheme->components()->with('form')->orderBy('sort_order')->get();
            $missing = [];
            $weighted = [];
            $snapshot = [];

            foreach ($components as $component) {
                $submission = $this->latestSubmission($locked, $component->form->assessor_type);

                if (! $submission instanceof AssessmentSubmission) {
                    $missing[] = $component->label;

                    continue;
                }

                $score = (string) $submission->component_score;
                $weighted[] = ['score' => $score, 'weight' => $component->weight];
                $snapshot[] = [
                    'label' => $component->label,
                    'assessor_type' => $component->form->assessor_type->value,
                    'weight' => $component->weight,
                    'score' => $score,
                ];
            }

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'missing_components' => 'Komponen belum lengkap: '.implode(', ', $missing).'.',
                ]);
            }

            $finalScore = $this->calculator->finalScore($weighted);
            $isPass = $this->calculator->passes($scheme->passing_score, $finalScore);

            $versionNo = (int) FinalGrade::query()
                ->where('application_id', $locked->id)
                ->max('version_no') + 1;

            FinalGrade::query()
                ->where('application_id', $locked->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $grade = FinalGrade::query()->create([
                'application_id' => $locked->id,
                'scheme_id' => $scheme->id,
                'version_no' => $versionNo,
                'final_score' => $finalScore,
                'is_pass' => $isPass,
                'component_snapshot' => $snapshot,
                'is_current' => true,
                'finalized_by' => $actor->id,
                'finalized_at' => now(),
            ]);

            if ($scheme->locked_at === null) {
                $scheme->fill(['locked_at' => now()])->save();
            }

            $this->audit->log(
                action: 'final_grade.finalized',
                subjectType: FinalGrade::class,
                subjectId: $grade->id,
                new: [
                    'application_id' => $locked->id,
                    'version_no' => $versionNo,
                    'final_score' => $finalScore,
                    'is_pass' => $isPass,
                ],
            );

            return $grade;
        }, 3);
    }

    private function latestSubmission(Application $application, AssessorType $type): ?AssessmentSubmission
    {
        if ($type === AssessorType::Industry) {
            return AssessmentSubmission::query()
                ->where('application_id', $application->id)
                ->where('assessor_type', AssessorType::Industry->value)
                ->whereNotNull('locked_at')
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->first();
        }

        return AssessmentSubmission::query()
            ->where('application_id', $application->id)
            ->where('assessor_type', AssessorType::Defense->value)
            ->whereNotNull('defense_schedule_id')
            ->with('defenseSchedule')
            ->get()
            ->sortByDesc(fn (AssessmentSubmission $submission): array => [
                $submission->defenseSchedule->attempt_no,
                $submission->submitted_at->getTimestamp(),
                $submission->id,
            ])
            ->first();
    }
}
