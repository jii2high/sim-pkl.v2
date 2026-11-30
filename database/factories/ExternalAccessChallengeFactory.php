<?php

namespace Database\Factories;

use App\Models\ExternalAccessChallenge;
use App\Models\ExternalAccessLink;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExternalAccessChallenge>
 */
class ExternalAccessChallengeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'link_id' => ExternalAccessLink::factory(),
            'code_hash' => hash('sha256', '123456'),
            'expires_at' => now()->addMinutes(10),
        ];
    }
}
