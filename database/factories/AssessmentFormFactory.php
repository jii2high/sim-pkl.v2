<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\AssessmentForm;
use App\Models\Major;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssessmentForm>
 */
class AssessmentFormFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'major_id' => Major::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'is_template' => false,
            'title' => fake()->sentence(3),
            'assessor_type' => 'industry',
            'uses_time_allocation' => false,
            'has_attendance' => false,
            'has_notes' => false,
            'created_by' => User::factory(),
        ];
    }
}
