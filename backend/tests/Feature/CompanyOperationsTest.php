<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\Role;

class CompanyOperationsTest extends TestCase
{
    use RefreshDatabase;

    private $adminToken;
    private $companyToken;
    private $company;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $adminRole = Role::factory()->create(['name' => 'super_admin']);
        $companyRole = Role::factory()->create(['name' => 'company']);

        // Create admin user
        $admin = User::factory()->create(['email' => 'admin@test.com']);
        $admin->roles()->attach($adminRole);
        $this->adminToken = $admin->createToken('Admin Token')->plainTextToken;

        // Create company user and company
        $companyUser = User::factory()->create(['email' => 'company@test.com']);
        $companyUser->roles()->attach($companyRole);
        $this->companyToken = $companyUser->createToken('Company Token')->plainTextToken;

        $this->company = Company::factory()->create([
            'user_id' => $companyUser->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function admin_can_create_company()
    {
        $user = User::factory()->create(['email' => 'companyowner@test.com']);
        $companyData = [
            'user_id' => $user->id,
            'name' => 'Test Company Ltd',
            'email' => 'company@testcompany.com',
            'phone' => '1234567890',
            'industry' => 'IT Services',
            'address' => '123 Test Street',
            'city' => 'Test City',
            'state' => 'Test State',
            'pincode' => '123456',
            'gst_number' => 'GST123456789',
            'pan_number' => 'PAN1234567',
            'is_active' => true
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken
        ])->postJson('/api/v1/admin/companies', $companyData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'name', 'email', 'industry']
            ]);

        $this->assertDatabaseHas('companies', [
            'name' => 'Test Company Ltd',
            'email' => 'company@testcompany.com'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_view_own_profile()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'name', 'email']
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_update_own_profile()
    {
        $updateData = [
            'phone' => '9876543210',
            'address' => 'Updated Address',
            'city' => 'Updated City'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->putJson('/api/v1/company/profile', $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'phone' => '9876543210',
                    'address' => 'Updated Address',
                    'city' => 'Updated City'
                ]
            ]);

        $this->assertDatabaseHas('companies', [
            'id' => $this->company->id,
            'phone' => '9876543210',
            'address' => 'Updated Address'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_labour()
    {
        $labourData = [
            'full_name' => 'John Doe',
            'email' => 'john.doe@example.com',
            'date_of_birth' => '1990-01-01',
            'gender' => 'male',
            'phone' => '1234567890',
            'address' => 'Labour Address',
            'city' => 'Labour City',
            'aadhaar_number' => '123456789012',
            'pan_number' => 'PAN1234567',
            'bank_name' => 'Test Bank',
            'bank_account_number' => '1234567890',
            'bank_ifsc_code' => 'TEST0001',
            'daily_wage_rate' => 1000,
            'is_active' => true
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/labours', $labourData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'full_name', 'employee_id']
            ]);

        $this->assertDatabaseHas('labours', [
            'first_name' => 'John',
            'last_name' => 'Doe',
            'current_employer_id' => $this->company->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_list_own_labours()
    {
        // Create labours for this company
        Labour::factory()->count(3)->create([
            'current_employer_id' => $this->company->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/labours');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'full_name', 'employee_id']
                ]
            ]);

        $responseData = $response->json();
        $this->assertCount(3, $responseData['data']);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_update_labour()
    {
        $labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'first_name' => 'Old',
            'last_name' => 'Name'
        ]);

        $updateData = [
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'phone' => '9876543210',
            'daily_wage_rate' => 35000
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->putJson("/api/v1/company/labours/{$labour->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true
            ]);

        $this->assertDatabaseHas('labours', [
            'id' => $labour->id,
            'first_name' => 'Updated',
            'last_name' => 'Name',
            'daily_wage_rate' => 35000
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_cannot_update_other_company_labour()
    {
        // Create another company and labour
        $otherCompany = Company::factory()->create();
        $otherLabour = Labour::factory()->create([
            'current_employer_id' => $otherCompany->id
        ]);

        $updateData = ['full_name' => 'Hacked Name'];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->putJson("/api/v1/company/labours/{$otherLabour->id}", $updateData);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_validation_works()
    {
        $invalidData = [
            'name' => '',
            'email' => 'invalid-email',
            'gst_number' => 'invalid-gst-format',
            'pan_number' => 'invalid-pan'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->adminToken
        ])->postJson('/api/v1/admin/companies', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['name', 'email']
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_validation_works()
    {
        $invalidData = [
            'full_name' => '',
            'aadhaar_number' => 'invalid-aadhar',
            'pan_number' => 'invalid-pan',
            'daily_wage_rate' => 'invalid-salary'
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/labours', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['full_name', 'aadhaar_number']
            ]);
    }
}

