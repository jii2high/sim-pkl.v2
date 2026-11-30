<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\IntroductionGroup;
use App\Models\IntroductionGroupMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntroductionGroupMember>
 */
class IntroductionGroupMemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'group_id' => IntroductionGroup::factory(),
            'application_id' => Application::factory(),
            'joined_at' => now(),
        ];
    }
}
