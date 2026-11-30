<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<File>
 */
class FileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'uuid' => fake()->unique()->uuid(),
            'disk' => 'private',
            'path' => 'laporan/'.now()->format('Y/m').'/'.fake()->unique()->uuid().'.pdf',
            'original_name' => 'laporan.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => fake()->numberBetween(10_000, 5_000_000),
            'sha256' => hash('sha256', fake()->unique()->uuid()),
            'category' => 'laporan',
            'uploaded_by' => User::factory(),
        ];
    }
}
