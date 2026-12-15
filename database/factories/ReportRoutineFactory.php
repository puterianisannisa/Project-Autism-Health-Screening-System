<?php

namespace Database\Factories;

use App\Models\ReportChild;
use App\Models\ReportRoutine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportRoutine>
 */
class ReportRoutineFactory extends Factory
{
    public function definition(): array
    {
        return [
            'child_id' => ReportChild::factory(),
            'title' => fake()->sentence(4),
            'category' => fake()->randomElement(['Therapy', 'Learning', 'Meals', 'Bedtime']),
            'scheduled_time' => fake()->randomElement(['08:00', '11:00', '15:30', '20:00']),
            'log_date' => now()->toDateString(),
            'status' => fake()->randomElement(['Done', 'Pending', 'Missed']),
            'notes' => fake()->sentence(8),
        ];
    }
}
