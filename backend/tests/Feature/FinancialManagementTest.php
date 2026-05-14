<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\SalaryRecord;
use App\Models\Payment;
use App\Models\GstFiling;
use App\Models\PfEsiFiling;
use App\Models\Role;
use App\Models\CompanySubscription;
use App\Models\SubscriptionPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FinancialManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdminToken;
    protected $companyToken;
    protected $company;
    protected $labour;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles first
        $superAdminRole = Role::factory()->withRole('super_admin')->create();
        $companyRole = Role::factory()->withRole('company')->create();
        $labourRole = Role::factory()->withRole('labour')->create();

        // Create super admin
        $superAdmin = User::factory()->create(['email' => 'superadmin@example.com']);
        $superAdmin->roles()->attach($superAdminRole);
        $this->superAdminToken = $superAdmin->createToken('test-token')->plainTextToken;

        // Create company user and company
        $companyUser = User::factory()->create([
            'email' => 'company@example.com',
        ]);
        $companyUser->roles()->attach($companyRole);
        $this->companyToken = $companyUser->createToken('test-token')->plainTextToken;

        $this->company = Company::factory()->create([
            'user_id' => $companyUser->id
        ]);

        // Create a subscription plan with all features
        $subscriptionPlan = SubscriptionPlan::factory()->create([
            'name' => 'Premium Plan',
            'slug' => 'premium-plan',
            'description' => 'All features plan',
            'price' => 999,
            'features' => ['gst_filing', 'pf_esi_filing', 'payroll', 'attendance', 'labour_management'],
            'is_active' => true,
        ]);

        // Create an active subscription for the company
        CompanySubscription::factory()->create([
            'company_id' => $this->company->id,
            'subscription_plan_id' => $subscriptionPlan->id,
            'status' => 'active',
            'current_period_start' => now(),
            'current_period_end' => now()->addMonths(12),
            'ends_at' => now()->addMonths(12),
        ]);

        // Create labour for the company
        $labourUser = User::factory()->create(['email' => 'labour@example.com']);
        $labourUser->roles()->attach($labourRole);
        $this->labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'user_id' => $labourUser->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_salary_record()
    {
        $salaryData = [
            'labour_id' => $this->labour->id,
            'salary_month' => now()->format('Y-m-01'),
            'total_working_days' => 30,
            'present_days' => 28,
            'absent_days' => 2,
            'working_hours' => 224,
            'overtime_hours' => 8,
            'basic_salary' => 30000,
            'allowances' => [
                [
                    'id' => 1,
                    'name' => 'Overtime Allowance',
                    'code' => 'OT_ALLOWANCE',
                    'type' => 'fixed',
                    'amount' => 6000
                ],
                [
                    'id' => 2,
                    'name' => 'Conveyance Allowance',
                    'code' => 'CONVEYANCE',
                    'type' => 'fixed',
                    'amount' => 1920
                ],
                [
                    'id' => 3,
                    'name' => 'HRA',
                    'code' => 'HRA',
                    'type' => 'percentage',
                    'amount' => 12000
                ],
                [
                    'id' => 4,
                    'name' => 'Other Allowances',
                    'code' => 'OTHER_ALLOWANCES',
                    'type' => 'fixed',
                    'amount' => 2000
                ]
            ],
            'deductions' => [
                [
                    'id' => 1,
                    'name' => 'PF Employee Contribution',
                    'code' => 'PF_EMPLOYEE',
                    'type' => 'percentage',
                    'amount' => 3600
                ],
                [
                    'id' => 2,
                    'name' => 'ESI Employee Contribution',
                    'code' => 'ESI_EMPLOYEE',
                    'type' => 'percentage',
                    'amount' => 225
                ],
                [
                    'id' => 3,
                    'name' => 'Professional Tax',
                    'code' => 'PROFESSIONAL_TAX',
                    'type' => 'fixed',
                    'amount' => 235
                ],
                [
                    'id' => 4,
                    'name' => 'Income Tax',
                    'code' => 'INCOME_TAX',
                    'type' => 'fixed',
                    'amount' => 1500
                ],
                [
                    'id' => 5,
                    'name' => 'Other Deductions',
                    'code' => 'OTHER_DEDUCTIONS',
                    'type' => 'fixed',
                    'amount' => 500
                ]
            ],
            'gross_salary' => 51920,
            'total_deductions' => 6060,
            'net_salary' => 45860,
            'status' => 'pending',
            'remarks' => 'Monthly salary for January',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/salaries', $salaryData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'labour_id',
                    'basic_salary',
                    'net_salary',
                    'salary_month'
                ]
            ]);

        $this->assertDatabaseHas('salary_records', [
            'labour_id' => $this->labour->id,
            'basic_salary' => 30000,
            'net_salary' => 45860
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_list_salary_records()
    {
        SalaryRecord::factory()->count(3)->create([
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/salaries');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'labour_id', 'basic_salary', 'net_salary', 'salary_month']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_view_own_salary_records()
    {
        SalaryRecord::factory()->count(2)->create([
            'labour_id' => $this->labour->id
        ]);

        $labourToken = $this->labour->user->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $labourToken
        ])->getJson('/api/v1/labour/salaries');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'basic_salary', 'net_salary', 'salary_month']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_payment()
    {
        $paymentData = [
            'transaction_id' => 'TXN_' . time() . '_' . rand(1000, 9999),
            'labour_id' => $this->labour->id,
            'payment_type' => 'labour_payout',
            'gateway_name' => 'bank_transfer',
            'amount' => 30865,
            'description' => 'Monthly salary payment',
            'status' => 'completed',
            'is_test_mode' => false,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/payments', $paymentData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'labour_id',
                    'amount',
                    'payment_type',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('payments', [
            'labour_id' => $this->labour->id,
            'amount' => 30865,
            'status' => 'completed'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_gst_filing()
    {
        $gstData = [
            'gst_return_type' => 'GSTR-3B',
            'period_start' => now()->startOfQuarter()->format('Y-m-d'),
            'period_end' => now()->endOfQuarter()->format('Y-m-d'),
            'gross_turnover' => 500000,
            'taxable_turnover' => 450000,
            'cgst_amount' => 22500,
            'sgst_amount' => 22500,
            'igst_amount' => 0,
            'total_tax_amount' => 45000,
            'total_payable_amount' => 45000,
            'due_date' => now()->addDays(30)->format('Y-m-d'),
            'filing_status' => 'ready_for_filing',
            'challan_number' => 'GST001234',
            'payment_mode' => 'online',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/gst-filings', $gstData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'gst_return_type',
                    'total_tax_amount',
                    'filing_status'
                ]
            ]);

        $this->assertDatabaseHas('gst_filings', [
            'gst_return_type' => 'GSTR-3B',
            'total_tax_amount' => 45000,
            'filing_status' => 'ready_for_filing'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_pf_esi_filing()
    {
        $pfEsiData = [
            'compliance_type' => 'pf',
            'establishment_code' => 'MH/12345',
            'period_start' => now()->startOfMonth()->format('Y-m-d'),
            'period_end' => now()->endOfMonth()->format('Y-m-d'),
            'total_employees' => 25,
            'total_wages' => 375000,
            'employer_contribution' => 45000,
            'employee_contribution' => 45000,
            'total_payable_amount' => 95625,
            'due_date' => now()->addDays(15)->format('Y-m-d'),
            'filing_status' => 'ready_for_filing',
            'challan_number' => 'PF001234',
            'payment_mode' => 'online',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/pf-esi-filings', $pfEsiData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'compliance_type',
                    'total_payable_amount',
                    'filing_status'
                ]
            ]);

        $this->assertDatabaseHas('pf_esi_filings', [
            'compliance_type' => 'pf',
            'filing_status' => 'ready_for_filing'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_manage_payment_credentials()
    {
        $credentialData = [
            'company_id' => $this->company->id,
            'gateway_name' => 'Razorpay',
            'gateway_type' => 'payment_gateway',
            'credentials' => [
                'api_key' => 'rzp_test_1234567890',
                'api_secret' => 'secret1234567890',
                'webhook_secret' => 'webhook_secret_123'
            ],
            'config' => [
                'environment' => 'test',
                'webhook_url' => 'https://example.com/webhook'
            ],
            'is_active' => true,
            'is_test_mode' => true,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->superAdminToken
        ])->postJson('/api/v1/admin/payment-credentials', $credentialData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'gateway_name',
                    'is_active'
                ]
            ]);

        $this->assertDatabaseHas('payment_credentials', [
            'gateway_name' => 'Razorpay',
            'is_test_mode' => true
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_manage_settings()
    {
        $settingData = [
            'key' => 'app.maintenance_mode',
            'value' => 'false',
            'type' => 'boolean',
            'description' => 'Enable maintenance mode',
            'is_public' => false,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->superAdminToken
        ])->postJson('/api/v1/admin/settings', $settingData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'key',
                    'value',
                    'type'
                ]
            ]);

        $this->assertDatabaseHas('settings', [
            'key' => 'app.maintenance_mode',
            'value' => 'false'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function salary_validation_works()
    {
        $invalidData = [
            'labour_id' => $this->labour->id,
            'salary_month' => now()->format('Y-m-01'),
            'basic_salary' => -1000, // Invalid negative salary
            'gross_salary' => 25000,
            'net_salary' => 25000,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/salaries', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function payment_validation_works()
    {
        $invalidData = [
            'labour_id' => $this->labour->id,
            'amount' => -500, // Invalid negative amount
            'payment_type' => 'invalid_type',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/payments', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }
}

