<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\LabourAdvance;
use App\Models\Company;
use App\Models\Labour;

class LabourAdvanceFactory extends Factory
{
    protected $model = LabourAdvance::class;

    public function definition(): array
    {
        $company = Company::factory()->create();
        $labour = Labour::factory()->create([
            'current_employer_id' => $company->id
        ]);

        $advanceAmount = $this->faker->numberBetween(1000, 50000);
        $totalInstallments = $this->faker->numberBetween(1, 12);

        return [
            'company_id' => $company->id,
            'labour_id' => $labour->id,
            'advance_amount' => $advanceAmount,
            'installment_amount' => $advanceAmount / $totalInstallments,
            'total_installments' => $totalInstallments,
            'remaining_installments' => $totalInstallments,
            'remaining_balance' => $advanceAmount,
            'advance_date' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'start_deduction_date' => now()->addMonth(),
            'purpose' => $this->faker->sentence(),
            'status' => $this->faker->randomElement(['pending', 'approved', 'active', 'completed', 'cancelled']),
            'notes' => $this->faker->sentence(),
            'approved_by' => $this->faker->numberBetween(1, 10),
            'approved_at' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'processed_by' => $this->faker->numberBetween(1, 10),
        ];
    }
}
