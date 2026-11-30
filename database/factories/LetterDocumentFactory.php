<?php

namespace Database\Factories;

use App\Models\File;
use App\Models\Letter;
use App\Models\LetterDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterDocument>
 */
class LetterDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'letter_id' => Letter::factory(),
            'file_id' => File::factory(),
            'uploaded_by' => User::factory(),
        ];
    }
}
