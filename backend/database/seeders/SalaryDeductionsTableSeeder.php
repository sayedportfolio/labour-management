<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SalaryDeduction;
use App\Models\Company;

class SalaryDeductionsTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all companies
        $companies = Company::all();

        foreach ($companies as $company) {
            // Create default deductions for each company
            $defaultDeductions = [
                [
                    'company_id' => $company->id,
                    'name' => 'Provident Fund (Employee Contribution)',
                    'code' => 'PF_EMP',
                    'type' => 'statutory',
                    'statutory_type' => 'pf',
                    'description' => 'Employee contribution to Provident Fund (12% of basic salary)',
                    'is_mandatory' => true,
                    'is_active' => true,
                    'sort_order' => 1,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'ESI (Employee Contribution)',
                    'code' => 'ESI_EMP',
                    'type' => 'statutory',
                    'statutory_type' => 'esi',
                    'description' => 'Employee contribution to ESI (0.75% of gross salary, max ₹1500)',
                    'is_mandatory' => true,
                    'is_active' => true,
                    'sort_order' => 2,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'Professional Tax',
                    'code' => 'PROF_TAX',
                    'type' => 'statutory',
                    'statutory_type' => 'professional_tax',
                    'description' => 'State professional tax based on salary slabs',
                    'is_mandatory' => true,
                    'is_active' => true,
                    'sort_order' => 3,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'Advance Recovery',
                    'code' => 'ADV_REC',
                    'type' => 'fixed',
                    'amount' => 0, // Will be calculated dynamically
                    'description' => 'Monthly recovery of outstanding advances',
                    'is_mandatory' => false,
                    'is_active' => true,
                    'sort_order' => 4,
                ],
                [
                    'company_id' => $company->id,
                    'name' => 'Loan Recovery',
                    'code' => 'LOAN_REC',
                    'type' => 'fixed',
                    'amount' => 0, // Will be calculated dynamically
                    'description' => 'Monthly recovery of outstanding loans',
                    'is_mandatory' => false,
                    'is_active' => true,
                    'sort_order' => 5,
                ],
            ];

            foreach ($defaultDeductions as $deduction) {
                SalaryDeduction::create($deduction);
            }
        }
    }
}
