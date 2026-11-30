<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\File;
use App\Models\GuidanceEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuidanceEntry>
 */
class GuidanceEntryFactory extends Factory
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
            'student_file_id' => File::factory(),
            'uploaded_at' => now(),
        ];
    }
}
