<?php

namespace Database\Factories;

use App\Models\Report;
use App\Models\ReportChild;
use App\Models\ReportScreening;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportScreening>
 */
class ReportScreeningFactory extends Factory
{
    public function definition(): array
    {
        $score = fake()->numberBetween(0, 12);

        return [
            'child_id' => ReportChild::factory(),
            'screening_date' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'score' => $score,
            'risk_level' => Report::riskLevelFromScore($score),
            'confidence_level' => fake()->randomElement(Report::CONFIDENCE_LEVELS),
            'completion_status' => 'Completed (20/20)',
            'summary' => fake()->sentence(12),
        ];
    }
}
