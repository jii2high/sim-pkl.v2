<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\GradingScheme;
use App\Models\Major;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingScheme>
 */
class GradingSchemeFactory extends Factory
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
            'status' => 'draft',
            'created_by' => User::factory(),
        ];
    }
}
