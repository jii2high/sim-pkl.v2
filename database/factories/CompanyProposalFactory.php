<?php

namespace Database\Factories;

use App\Enums\CompanyProposalStatus;
use App\Models\AcademicYear;
use App\Models\CompanyProposal;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CompanyProposal>
 */
class CompanyProposalFactory extends Factory
{
    protected $model = CompanyProposal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'name' => fake()->unique()->company(),
            'address' => fake()->address(),
            'phone' => fake()->numerify('021#######'),
            'email' => fake()->unique()->safeEmail(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('08##########'),
            'status' => CompanyProposalStatus::Menunggu,
        ];
    }
}
