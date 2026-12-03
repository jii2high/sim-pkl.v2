<?php

namespace Tests\Feature\Assessment\Concerns;

use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\GradingScheme;
use Tests\Feature\Defense\Concerns\BuildsDefense;

/**
 * Extends the defense world with a 50/50 industry + defense scheme and helpers
 * to seed submissions, so the M7.5 finalisation, unlock, release, and print
 * tests share one setup.
 */
trait BuildsGrades
{
    use BuildsDefense;

    /**
     * @return array<string, mixed>
     */
    protected function gradeWorld(): array
    {
        $world = $this->defenseWorld();

        $industry = AssessmentForm::factory()->create([
            'major_id' => $world['major']->id,
            'academic_year_id' => $world['year']->id,
            'assessor_type' => 'industry',
            'is_template' => false,
            'title' => 'Formulir Penilaian Industri',
            'created_by' => $world['kaprog']->id,
        ]);
        $section = $industry->sections()->create(['sort_order' => 0, 'title' => 'SOFT SKILL']);
        $section->items()->create(['form_id' => $industry->id, 'sort_order' => 0, 'label' => 'Etika']);
        $section->items()->create(['form_id' => $industry->id, 'sort_order' => 1, 'label' => 'Disiplin']);

        /** @var GradingScheme $scheme */
        $scheme = $world['scheme'];
        $scheme->components()->delete();
        $scheme->components()->create([
            'form_id' => $world['form']->id,
            'label' => 'Nilai Sidang',
            'weight' => '50',
            'sort_order' => 0,
        ]);
        $scheme->components()->create([
            'form_id' => $industry->id,
            'label' => 'Nilai Industri',
            'weight' => '50',
            'sort_order' => 1,
        ]);

        $world['industry'] = $industry;

        return $world;
    }

    /**
     * @param  array<string, mixed>  $world
     */
    protected function industrySubmission(array $world, Application $application, string $score): AssessmentSubmission
    {
        return AssessmentSubmission::query()->create([
            'form_id' => $world['industry']->id,
            'application_id' => $application->id,
            'assessor_type' => 'industry',
            'defense_schedule_id' => null,
            'external_person_id' => ExternalPerson::factory()->create()->id,
            'component_score' => $score,
            'submitted_at' => now(),
            'locked_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $world
     */
    protected function defenseSubmission(
        array $world,
        Application $application,
        string $score,
        int $attemptNo = 1,
        string $status = 'completed',
    ): AssessmentSubmission {
        $schedule = DefenseSchedule::factory()->create([
            'application_id' => $application->id,
            'examiner_external_person_id' => $world['examinerA']->id,
            'scheduled_by' => $world['kaprog']->id,
            'status' => $status,
            'attempt_no' => $attemptNo,
        ]);

        return AssessmentSubmission::query()->create([
            'form_id' => $world['form']->id,
            'application_id' => $application->id,
            'assessor_type' => 'defense',
            'defense_schedule_id' => $schedule->id,
            'external_person_id' => $world['examinerA']->id,
            'component_score' => $score,
            'submitted_at' => now(),
            'locked_at' => now(),
        ]);
    }

    protected function seedCompleteSubmissions(array $world, Application $application, string $industry = '80', string $defense = '90'): AssessmentSubmission
    {
        $this->industrySubmission($world, $application, $industry);

        return $this->defenseSubmission($world, $application, $defense);
    }
}
