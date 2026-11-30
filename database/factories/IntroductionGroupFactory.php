<?php

namespace Database\Factories;

use App\Models\CompanyPeriod;
use App\Models\IntroductionGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntroductionGroup>
 */
class IntroductionGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_period_id' => CompanyPeriod::factory(),
            'academic_year_id' => fn (array $attributes) => CompanyPeriod::findOrFail((int) $attributes['company_period_id'])->academic_year_id,
        ];
    }
}
