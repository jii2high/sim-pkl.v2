<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company(),
            'address' => fake()->address(),
            'email' => fake()->unique()->safeEmail(),
            'email_normalized' => fn (array $attributes) => strtolower((string) $attributes['email']),
            'is_active' => true,
        ];
    }
}
