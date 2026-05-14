<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\PfEsiContribution;
use App\Models\Company;
use App\Models\Labour;
use App\Models\SalaryRecord;

class PfEsiContributionFactory extends Factory
{
    protected $model = PfEsiContribution::class;

    public function definition(): array
    {
        $type = $this->faker->randomElement(['pf', 'esi']);
        $amount = $this->faker->numberBetween(500, 2000);

        return [
            'company_id' => Company::factory(),
            'labour_id' => Labour::factory(),
            'salary_id' => SalaryRecord::factory(),
            'contribution_type' => $type,
            'employee_contribution' => $amount,
            'employer_contribution' => round($amount * 1.1, 2),
            'total' => round($amount * 2.1, 2),
            'status' => 'pending',
            'for_month' => now()->startOfMonth()->toDateString(),
        ];
    }
}
