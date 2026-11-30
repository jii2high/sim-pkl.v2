<?php

namespace Database\Factories;

use App\Models\AssessmentForm;
use App\Models\GradingScheme;
use App\Models\GradingSchemeComponent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingSchemeComponent>
 */
class GradingSchemeComponentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'scheme_id' => GradingScheme::factory(),
            'form_id' => AssessmentForm::factory(),
            'label' => fake()->word(),
            'weight' => fake()->randomFloat(2, 10, 50),
            'sort_order' => 0,
        ];
    }
}
