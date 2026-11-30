<?php

namespace Database\Factories;

use App\Models\CompanyPeriod;
use App\Models\File;
use App\Models\Letter;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Letter>
 */
class LetterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_period_id' => CompanyPeriod::factory(),
            'academic_year_id' => fn (array $attributes) => CompanyPeriod::findOrFail((int) $attributes['company_period_id'])->academic_year_id,
            'letter_type' => 'pengantar',
            'number_kind' => 'pengantar',
            'supervisor_user_id' => null,
            'sequence_no' => fake()->unique()->numberBetween(1, 9999),
            'sequence_suffix' => '',
            'letter_number' => fake()->unique()->numerify('421/####/SMKN1/####'),
            'verification_token_hash' => hash('sha256', fake()->unique()->uuid()),
            'status' => 'berlaku',
            'pdf_file_id' => File::factory(),
            'principal_signature_file_id' => File::factory(),
            'issued_at' => now(),
            'issued_by' => User::factory(),
        ];
    }
}
