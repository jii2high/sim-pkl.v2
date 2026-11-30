<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\Report;
use App\Models\ReportVersion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportVersion>
 */
class ReportVersionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'report_id' => Report::factory(),
            'version_no' => 1,
            'file_id' => File::factory(),
            'sha256' => hash('sha256', fake()->unique()->uuid()),
            'uploaded_by' => User::factory(),
            'uploaded_at' => now(),
        ];
    }
}
