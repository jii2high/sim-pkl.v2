<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\CompanyContact;
use App\Models\ExternalPerson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyContact>
 */
class CompanyContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'external_person_id' => ExternalPerson::factory(),
            'contact_role' => 'pembimbing_industri',
            'starts_at' => now(),
        ];
    }
}
