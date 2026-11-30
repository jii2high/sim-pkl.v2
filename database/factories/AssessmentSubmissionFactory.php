<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\AssessmentForm;
use App\Models\AssessmentSubmission;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentSubmission>
 */
class AssessmentSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'defense_schedule_id' => fn (array $attributes) => DefenseSchedule::factory()->create(['application_id' => $attributes['application_id']])->id,
            'form_id' => AssessmentForm::factory(),
            'assessor_type' => 'defense',
            'external_person_id' => ExternalPerson::factory(),
            'component_score' => fake()->randomFloat(4, 60, 100),
            'submitted_at' => now(),
        ];
    }
}
