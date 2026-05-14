<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SalaryAllowance;
use App\Models\Company;

class SalaryAllowancesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all companies
        $companies = Company::all();

        foreach ($companies as $company) {
            // Create default allowances for each company
            $defaultAllowances = [
                [
                    'company_id' => $company->id,
                    'name' => 'House Rent Allowance',
                    'code' => 'HRA',
                    'type' => 'percentage',
                    'percentage' => 40.00, // 40% of basic salary
                    'description' => 'House Rent Allowance as per company policy',
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'Conveyance Allowance',
                    'code' => 'CONV',
                    'type' => 'fixed',
                    'amount' => 19200.00, // Monthly conveyance allowance
                    'description' => 'Monthly conveyance allowance for transportation',
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'Medical Allowance',
                    'code' => 'MED',
                    'type' => 'fixed',
                    'amount' => 1250.00, // Monthly medical allowance
                    'description' => 'Medical allowance for health expenses',
                    'is_active' => true,
                    'sort_order' => 3,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'LTA',
                    'code' => 'LTA',
                    'type' => 'percentage',
                    'percentage' => 8.33, // 1 month basic salary annually (8.33% monthly)
                    'description' => 'Leave Travel Allowance',
                    'is_active' => true,
                    'sort_order' => 4,
                ],
            ];

            foreach ($defaultAllowances as $allowance) {
                SalaryAllowance::create($allowance);
            }
        }
    }
}
