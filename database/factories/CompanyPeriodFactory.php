<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\Company;
use App\Models\CompanyPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyPeriod>
 */
class CompanyPeriodFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'quota_override' => null,
            'is_active' => true,
        ];
    }
}
