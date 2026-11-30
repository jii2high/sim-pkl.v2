<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\Import;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Import>
 */
class ImportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'import_type' => 'students',
            'source_file_id' => File::factory(),
            'status' => 'queued',
            'created_by' => User::factory(),
        ];
    }
}
