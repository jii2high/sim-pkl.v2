<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\ApplicationHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationHistory>
 */
class ApplicationHistoryFactory extends Factory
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
            'action' => 'created',
        ];
    }
}
