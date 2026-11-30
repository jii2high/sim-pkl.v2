<?php

namespace Database\Factories;

use App\Models\ExternalAccessLink;
use App\Models\ExternalPerson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalAccessLink>
 */
class ExternalAccessLinkFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purpose' => 'defense',
            'external_person_id' => ExternalPerson::factory(),
            'token_hash' => hash('sha256', fake()->unique()->uuid()),
            'expires_at' => now()->addDays(7),
            'created_by' => User::factory(),
        ];
    }
}
