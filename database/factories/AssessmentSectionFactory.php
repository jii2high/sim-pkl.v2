<?php

namespace Database\Factories;

use App\Models\AssessmentForm;
use App\Models\AssessmentSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentSection>
 */
class AssessmentSectionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'form_id' => AssessmentForm::factory(),
            'sort_order' => 0,
            'title' => fake()->sentence(3),
        ];
    }
}
