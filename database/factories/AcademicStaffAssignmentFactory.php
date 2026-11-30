<?php

namespace Database\Factories;

use App\Models\AcademicStaffAssignment;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicStaffAssignment>
 */
class AcademicStaffAssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'classroom_id' => Classroom::factory(),
            'academic_year_id' => fn (array $attributes) => Classroom::findOrFail((int) $attributes['classroom_id'])->academic_year_id,
            'user_id' => User::factory(),
            'assignment_role' => 'walas',
            'major_id' => null,
            'starts_at' => now(),
        ];
    }
}
