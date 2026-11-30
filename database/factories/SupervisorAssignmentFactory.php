<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\SupervisorAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupervisorAssignment>
 */
class SupervisorAssignmentFactory extends Factory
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
            'teacher_user_id' => User::factory(),
            'assigned_by' => User::factory(),
            'starts_at' => now(),
        ];
    }
}
