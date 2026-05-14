<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\LabourEmploymentHistory;
use App\Models\Labour;
use App\Models\Company;

class LabourEmploymentHistoryFactory extends Factory
{
    protected $model = LabourEmploymentHistory::class;

    public function definition(): array
    {
        $start = $this->faker->dateTimeBetween('-3 years', '-1 year');
        $end = (clone $start)->modify('+1 year');

        return [
            'labour_id' => Labour::factory(),
            'company_id' => Company::factory(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $this->faker->boolean(50) ? $end->format('Y-m-d') : null,
            'status' => $this->faker->randomElement(['active', 'terminated', 'completed']),
            'role' => $this->faker->jobTitle(),
            'notes' => $this->faker->sentence(),
        ];
    }
}
