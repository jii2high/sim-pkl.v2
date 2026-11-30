<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Classroom;
use App\Models\CompanyPeriod;
use App\Models\StudentEnrollment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_enrollment_id' => StudentEnrollment::factory(),
            'student_id' => fn (array $attributes) => StudentEnrollment::findOrFail((int) $attributes['student_enrollment_id'])->student_id,
            'academic_year_id' => fn (array $attributes) => StudentEnrollment::findOrFail((int) $attributes['student_enrollment_id'])->academic_year_id,
            'classroom_id' => fn (array $attributes) => StudentEnrollment::findOrFail((int) $attributes['student_enrollment_id'])->classroom_id,
            'major_id' => fn (array $attributes) => Classroom::findOrFail((int) $attributes['classroom_id'])->major_id,
            'company_period_id' => fn (array $attributes) => CompanyPeriod::factory()->create(['academic_year_id' => $attributes['academic_year_id']])->id,
            'status' => 'draft',
        ];
    }
}
