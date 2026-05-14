<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\LeaveRequest;
use App\Models\LabourAdvance;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\Role;
use App\Models\PaymentCredential;
use Illuminate\Foundation\Testing\RefreshDatabase;

class EnhancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected $companyToken;
    protected $labourToken;
    protected $company;
    protected $labour;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $companyRole = Role::factory()->create(['name' => 'company']);
        $labourRole = Role::factory()->create(['name' => 'labour']);

        // Create company user
        $companyUser = User::factory()->create(['email' => 'company@test.com']);
        $companyUser->roles()->attach($companyRole);

        $this->company = Company::factory()->create(['user_id' => $companyUser->id]);

        // Load company relationship before creating token
        $companyUser->load('company');
        $this->companyToken = $companyUser->createToken('test-token')->plainTextToken;

        // Create labour user
        $labourUser = User::factory()->create(['email' => 'labour@test.com']);
        $labourUser->roles()->attach($labourRole);
        $this->labourToken = $labourUser->createToken('test-token')->plainTextToken;

        $this->labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'user_id' => $labourUser->id
        ]);
    }

    // ==================== LEAVE REQUEST TESTS ====================

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_approve_leave_request()
    {
        $leave = LeaveRequest::factory()->create([
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/leave-requests/{$leave->id}/approve", [
            'notes' => 'Approved for vacation'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'approved'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_reject_leave_request()
    {
        $leave = LeaveRequest::factory()->create([
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/leave-requests/{$leave->id}/reject", [
            'reason' => 'Insufficient staff'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('leave_requests', [
            'id' => $leave->id,
            'status' => 'rejected'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_get_leave_balance()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson("/api/v1/company/leave-requests/{$this->labour->id}/balance");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'labour_id',
                'year',
                'balance'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_get_leave_statistics()
    {
        LeaveRequest::factory()->count(3)->create([
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/leave-requests/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_requests',
                'pending',
                'approved',
                'rejected'
            ]);
    }

    // ==================== ADVANCE TESTS ====================

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_approve_advance()
    {
        $labour2 = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
        ]);

        $advance = LabourAdvance::factory()->create([
            'company_id' => $this->company->id,
            'labour_id' => $labour2->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/labour-advances/{$advance->id}/approve", [
            'notes' => 'Approved for emergency'
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('labour_advances', [
            'id' => $advance->id,
            'status' => 'approved'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_reject_advance()
    {
        $labour2 = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
        ]);

        $advance = LabourAdvance::factory()->create([
            'company_id' => $this->company->id,
            'labour_id' => $labour2->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/labour-advances/{$advance->id}/reject", [
            'reason' => 'Already has pending advance'
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('labour_advances', [
            'id' => $advance->id,
            'status' => 'rejected'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_get_advance_statistics()
    {
        LabourAdvance::factory()->count(3)->create([
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/labour-advances/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_requests',
                'total_requested_amount',
                'pending_count',
                'approved_count'
            ]);
    }

    // ==================== JOB APPLICATION TESTS ====================

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_shortlist_job_application()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/job-applications/{$application->id}/shortlist");

        $response->assertStatus(200)
            ->assertJsonStructure(['message', 'data']);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'shortlisted'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_schedule_interview()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'shortlisted'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/job-applications/{$application->id}/schedule-interview", [
            'interview_date' => now()->addDays(5)->format('Y-m-d'),
            'interview_time' => '10:00 AM',
            'interview_location' => 'Company Office'
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'interview_scheduled'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_approve_job_application()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'shortlisted'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/job-applications/{$application->id}/approve", [
            'notes' => 'Selected for hire'
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'approved'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_reject_job_application()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/job-applications/{$application->id}/reject", [
            'reason' => 'Not meeting requirements'
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'rejected'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_extend_job_offer()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        $application = JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'approved'
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson("/api/v1/company/job-applications/{$application->id}/extend-offer", [
            'salary' => 25000,
            'start_date' => now()->addMonth()->format('Y-m-d')
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('job_applications', [
            'id' => $application->id,
            'status' => 'offer_extended'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_get_job_application_statistics()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);

        // Create multiple labours to avoid unique constraint
        $labour2 = Labour::factory()->create(['current_employer_id' => $this->company->id]);
        $labour3 = Labour::factory()->create(['current_employer_id' => $this->company->id]);

        JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);
        JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $labour2->id,
            'status' => 'pending'
        ]);
        JobApplication::factory()->create([
            'job_post_id' => $jobPost->id,
            'labour_id' => $labour3->id,
            'status' => 'pending'
        ]);

        // Use the existing token-based auth instead of actingAs
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/job-applications/statistics');

        // Debug: if fails, print response content
        if ($response->status() !== 200) {
            dump('Response:', $response->json());
        }

        $response->assertStatus(200)
            ->assertJsonStructure([
                'total_applications',
                'pending',
                'shortlisted',
                'approved'
            ]);
    }

    // ==================== PAYMENT TESTS ====================

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_have_payment_gateway()
    {
        $gateway = PaymentCredential::create([
            'company_id' => $this->company->id,
            'gateway_name' => 'razorpay',
            'gateway_type' => 'payment',
            'credentials' => [
                'key_id' => 'test_key',
                'key_secret' => 'test_secret'
            ],
            'is_active' => true,
            'is_test_mode' => true
        ]);

        $this->assertDatabaseHas('payment_credentials', [
            'id' => $gateway->id,
            'gateway_name' => 'razorpay',
            'is_active' => true
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function system_can_have_default_payment_gateway()
    {
        $gateway = PaymentCredential::create([
            'company_id' => null,
            'gateway_name' => 'razorpay',
            'gateway_type' => 'payment',
            'credentials' => [
                'key_id' => 'system_key',
                'key_secret' => 'system_secret'
            ],
            'is_active' => true,
            'is_test_mode' => false
        ]);

        $this->assertDatabaseHas('payment_credentials', [
            'id' => $gateway->id,
            'gateway_name' => 'razorpay'
        ]);
    }
}

