<?php

namespace Database\Factories;

use App\Models\AssessmentItem;
use App\Models\AssessmentScore;
use App\Models\AssessmentSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentScore>
 */
class AssessmentScoreFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'submission_id' => AssessmentSubmission::factory(),
            'form_id' => fn (array $attributes) => AssessmentSubmission::findOrFail((int) $attributes['submission_id'])->form_id,
            'item_id' => fn (array $attributes) => AssessmentItem::factory()->create(['form_id' => $attributes['form_id']])->id,
            'score' => fake()->randomFloat(2, 60, 100),
        ];
    }
}
