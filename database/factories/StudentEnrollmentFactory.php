<?php

namespace Database\Factories;

use App\Models\Classroom;
use App\Models\Student;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentEnrollment>
 */
class StudentEnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'classroom_id' => Classroom::factory(),
            'academic_year_id' => fn (array $attributes) => Classroom::findOrFail((int) $attributes['classroom_id'])->academic_year_id,
            'attendance_no' => fake()->numberBetween(1, 36),
            'status' => 'active',
            'enrolled_at' => now(),
        ];
    }
}
