<?php

namespace Database\Factories;

use App\Models\ReportChild;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportChild>
 */
class ReportChildFactory extends Factory
{
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'mykid_num' => fake()->numerify('24####-01-####'),
            'age_months' => fake()->numberBetween(16, 30),
            'gender' => fake()->randomElement(['Male', 'Female']),
            'guardian_relationship' => 'Mother ('.fake()->firstNameFemale().')',
            'address' => 'Johor Bahru, Johor',
        ];
    }
}
