<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportApproval;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportApproval>
 */
class ReportApprovalFactory extends Factory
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
            'step_no' => 1,
            'status' => 'waiting',
        ];
    }
}
