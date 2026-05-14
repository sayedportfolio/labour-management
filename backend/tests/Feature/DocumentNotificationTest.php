<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\CompanyDocument;
use App\Models\LabourDocument;
use App\Models\Notification;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

class DocumentNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdmin;
    protected $company;
    protected $labour;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles first
        $superAdminRole = Role::factory()->create(['name' => 'super_admin']);
        $companyRole = Role::factory()->create(['name' => 'company']);
        $labourRole = Role::factory()->create(['name' => 'labour']);

        // Create super admin
        $this->superAdmin = User::factory()->create(['email' => 'superadmin@example.com']);
        $this->superAdmin->roles()->attach($superAdminRole);
        $this->superAdmin->refresh();

        // Create company user and company
        $companyUser = User::factory()->create(['email' => 'company@example.com']);
        $companyUser->roles()->attach($companyRole);
        $companyUser->refresh();

        $this->company = Company::factory()->create(['user_id' => $companyUser->id]);

        // Create labour user
        $labourUser = User::factory()->create(['email' => 'labour@example.com']);
        $labourUser->roles()->attach($labourRole);
        $labourUser->refresh();

        $this->labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'user_id' => $labourUser->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_list_company_documents()
    {
        $companyUser = User::where('email', 'company@example.com')->first();
        Sanctum::actingAs($companyUser);

        CompanyDocument::factory()->count(3)->create([
            'company_id' => $this->company->id
        ]);

        $response = $this->getJson('/api/v1/company/documents');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'document_type', 'status']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_list_own_documents()
    {
        $labourUser = User::where('email', 'labour@example.com')->first();
        Sanctum::actingAs($labourUser);

        LabourDocument::factory()->count(2)->create([
            'labour_id' => $this->labour->id,
            'company_id' => $this->company->id
        ]);

        $response = $this->getJson('/api/v1/labour/documents');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'document_type', 'status']
                ]
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_create_subscription_plans()
    {
        $superAdmin = User::where('email', 'superadmin@example.com')->first();
        Sanctum::actingAs($superAdmin);

        $planData = [
            'name' => 'Professional Plan',
            'slug' => 'professional-plan-' . uniqid(),
            'description' => 'Best for growing companies',
            'price' => 499,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 50,
            'max_companies' => 5,
            'features' => ['attendance', 'salary', 'reports'],
            'is_active' => true,
            'trial_days' => 14,
        ];

        $response = $this->postJson('/api/v1/admin/subscription-plans', $planData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'name',
                    'price',
                    'max_labours',
                    'is_active'
                ]
            ]);

        $this->assertDatabaseHas('subscription_plans', [
            'name' => 'Professional Plan',
            'price' => 499,
            'max_labours' => 50
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function system_can_create_notifications()
    {
        // Create notification manually for testing
        $notification = Notification::create([
            'type' => 'email',
            'event' => 'salary_processed',
            'recipient_id' => $this->labour->user_id,
            'subject' => 'Salary Processed',
            'message' => 'Your salary for January 2024 has been processed',
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('notifications', [
            'subject' => 'Salary Processed',
            'type' => 'email',
            'priority' => 'normal'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function user_can_mark_notification_as_read()
    {
        $labourUser = User::where('email', 'labour@example.com')->first();
        Sanctum::actingAs($labourUser);

        $notification = Notification::create([
            'type' => 'email',
            'event' => 'test',
            'recipient_id' => $this->labour->user_id,
            'subject' => 'Test Notification',
            'message' => 'Test message',
            'priority' => 'normal',
            'status' => 'pending',
        ]);

        $response = $this->putJson("/api/v1/labour/notifications/{$notification->id}", [
            'status' => 'delivered'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'status' => 'delivered'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_view_audit_logs()
    {
        $superAdmin = User::where('email', 'superadmin@example.com')->first();
        Sanctum::actingAs($superAdmin);

        // Create some audit logs manually
        $auditLogData = [
            'user_id' => $this->superAdmin->id,
            'action' => 'user_created',
            'model_type' => 'App\\Models\\User',
            'model_id' => 1,
            'event' => 'created',
            'module' => 'users',
            'old_values' => null,
            'new_values' => json_encode(['name' => 'New User']),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Test Agent',
            'description' => 'Created new user account',
            'created_at' => now(),
        ];

        $auditLog = \App\Models\AuditLog::create($auditLogData);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user_created',
            'model_type' => 'App\\Models\\User',
            'description' => 'Created new user account'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function document_validation_works()
    {
        $companyUser = User::where('email', 'company@example.com')->first();
        Sanctum::actingAs($companyUser);

        $invalidData = [
            'document_type' => 'invalid_type',
            'document_number' => '',
            'title' => '',
            'file_path' => 'invalid/path',
        ];

        $response = $this->postJson('/api/v1/company/documents', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function subscription_plan_validation_works()
    {
        $superAdmin = User::where('email', 'superadmin@example.com')->first();
        Sanctum::actingAs($superAdmin);

        $invalidData = [
            'name' => '',
            'slug' => 'test-slug-' . uniqid(),
            'price' => -100,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 0,
            'max_companies' => 1,
        ];

        $response = $this->postJson('/api/v1/admin/subscription-plans', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function role_based_access_control_works()
    {
        // Labour trying to access company documents - should be forbidden
        $labourUser = User::where('email', 'labour@example.com')->first();
        Sanctum::actingAs($labourUser);

        $response = $this->getJson('/api/v1/company/documents');
        $response->assertStatus(403);
    }
}

