<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportChild;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    public function definition(): array
    {
        $risk = fake()->randomElement(Report::RISK_LEVELS);

        return [
            'child_id' => ReportChild::factory(),
            'title' => fake()->sentence(5),
            'report_date' => now()->toDateString(),
            'risk_score' => $risk === 'High' ? 9 : ($risk === 'Moderate' ? 5 : 1),
            'risk_level' => $risk,
            'confidence_level' => 'High',
            'next_step_action' => Report::nextStepActionForRisk($risk),
            'child_situation_notes' => fake()->paragraph(),
            'reviewer_notes' => null,
            'status' => 'Finalized',
        ];
    }
}
