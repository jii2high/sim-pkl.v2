<?php

namespace Database\Factories;

use App\Models\ExternalPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalPerson>
 */
class ExternalPersonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'organization' => fake()->company(),
            'email' => fake()->unique()->safeEmail(),
            'email_normalized' => fn (array $attributes) => strtolower((string) $attributes['email']),
            'is_active' => true,
        ];
    }
}
