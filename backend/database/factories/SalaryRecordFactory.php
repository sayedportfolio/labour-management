<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\SalaryRecord;
use App\Models\Company;
use App\Models\Labour;

class SalaryRecordFactory extends Factory
{
    protected $model = SalaryRecord::class;

    public function definition(): array
    {
        $basicSalary = $this->faker->numberBetween(15000, 35000);
        $totalWorkingDays = 30;
        $presentDays = $this->faker->numberBetween(25, 30);
        $absentDays = $totalWorkingDays - $presentDays;
        $workingHours = $presentDays * 8; // 8 hours per day
        $overtimeHours = $this->faker->numberBetween(0, 20);
        $overtimeAmount = $overtimeHours * ($basicSalary / 30 / 8 * 1.5); // Overtime rate

        $conveyanceAllowance = 1920; // Standard conveyance allowance
        $hra = $basicSalary * 0.4; // 40% of basic salary
        $otherAllowances = $this->faker->numberBetween(0, 2000);

        $grossSalary = $basicSalary + $overtimeAmount + $conveyanceAllowance + $hra + $otherAllowances;

        $pfEmployeeContribution = $basicSalary * 0.12; // 12% of basic
        $esiEmployeeContribution = min($basicSalary * 0.0075, 137); // 0.75% of basic, max Rs. 137
        $professionalTax = $this->faker->numberBetween(175, 300); // Professional tax
        $incomeTax = $this->faker->numberBetween(0, 2000);
        $otherDeductions = $this->faker->numberBetween(0, 500);

        $totalDeductions = $pfEmployeeContribution + $esiEmployeeContribution + $professionalTax + $incomeTax + $otherDeductions;
        $netSalary = $grossSalary - $totalDeductions;

        return [
            'company_id' => Company::factory(),
            'labour_id' => Labour::factory(),
            'salary_month' => now()->format('Y-m-01'),
            'total_working_days' => $totalWorkingDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'working_hours' => $workingHours,
            'overtime_hours' => $overtimeHours,
            'basic_salary' => $basicSalary,
            'allowances' => json_encode([
                [
                    'id' => 1,
                    'name' => 'Overtime Allowance',
                    'code' => 'OT_ALLOWANCE',
                    'type' => 'fixed',
                    'amount' => $overtimeAmount
                ],
                [
                    'id' => 2,
                    'name' => 'Conveyance Allowance',
                    'code' => 'CONVEYANCE',
                    'type' => 'fixed',
                    'amount' => $conveyanceAllowance
                ],
                [
                    'id' => 3,
                    'name' => 'HRA',
                    'code' => 'HRA',
                    'type' => 'percentage',
                    'amount' => $hra
                ],
                [
                    'id' => 4,
                    'name' => 'Other Allowances',
                    'code' => 'OTHER_ALLOWANCES',
                    'type' => 'fixed',
                    'amount' => $otherAllowances
                ]
            ]),
            'deductions' => json_encode([
                [
                    'id' => 1,
                    'name' => 'PF Employee Contribution',
                    'code' => 'PF_EMPLOYEE',
                    'type' => 'percentage',
                    'amount' => $pfEmployeeContribution
                ],
                [
                    'id' => 2,
                    'name' => 'ESI Employee Contribution',
                    'code' => 'ESI_EMPLOYEE',
                    'type' => 'percentage',
                    'amount' => $esiEmployeeContribution
                ],
                [
                    'id' => 3,
                    'name' => 'Professional Tax',
                    'code' => 'PROFESSIONAL_TAX',
                    'type' => 'fixed',
                    'amount' => $professionalTax
                ],
                [
                    'id' => 4,
                    'name' => 'Income Tax',
                    'code' => 'INCOME_TAX',
                    'type' => 'fixed',
                    'amount' => $incomeTax
                ],
                [
                    'id' => 5,
                    'name' => 'Other Deductions',
                    'code' => 'OTHER_DEDUCTIONS',
                    'type' => 'fixed',
                    'amount' => $otherDeductions
                ]
            ]),
            'gross_salary' => $grossSalary,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'status' => $this->faker->randomElement(['pending', 'approved', 'paid']),
            'remarks' => $this->faker->sentence(),
        ];
    }
}
