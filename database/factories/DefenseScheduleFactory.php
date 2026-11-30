<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\DefenseSchedule;
use App\Models\ExternalPerson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DefenseSchedule>
 */
class DefenseScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'examiner_external_person_id' => ExternalPerson::factory(),
            'scheduled_date' => fake()->dateTimeBetween('+1 week', '+2 months')->format('Y-m-d'),
            'starts_at' => '08:00',
            'ends_at' => '09:00',
            'room' => 'Ruang '.fake()->numberBetween(1, 6),
            'status' => 'scheduled',
            'attempt_no' => 1,
            'scheduled_by' => User::factory(),
        ];
    }
}
