<?php

namespace Database\Factories;

use App\Models\AssessmentForm;
use App\Models\AssessmentItem;
use App\Models\AssessmentSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentItem>
 */
class AssessmentItemFactory extends Factory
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
            'section_id' => fn (array $attributes) => AssessmentSection::factory()->create(['form_id' => $attributes['form_id']])->id,
            'sort_order' => 0,
            'label' => fake()->sentence(4),
        ];
    }
}
