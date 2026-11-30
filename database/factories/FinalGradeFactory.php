<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\FinalGrade;
use App\Models\GradingScheme;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FinalGrade>
 */
class FinalGradeFactory extends Factory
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
            'scheme_id' => GradingScheme::factory(),
            'version_no' => 1,
            'final_score' => fake()->randomFloat(2, 60, 100),
            'component_snapshot' => [],
            'is_current' => true,
            'finalized_by' => User::factory(),
            'finalized_at' => now(),
        ];
    }
}
