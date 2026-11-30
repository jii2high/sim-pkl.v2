<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Letter;
use App\Models\LetterItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LetterItem>
 */
class LetterItemFactory extends Factory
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
            'application_id' => Application::factory(),
        ];
    }
}
