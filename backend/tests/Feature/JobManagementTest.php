<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\JobPost;
use App\Models\JobApplication;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class JobManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $superAdminToken;
    protected $companyToken;
    protected $labourToken;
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
        $this->superAdmin = User::factory()->create([
            'email' => 'superadmin@example.com',
        ]);
        $this->superAdmin->roles()->attach($superAdminRole);
        $this->superAdminToken = $this->superAdmin->createToken('test-token')->plainTextToken;

        // Create company user and company
        $companyUser = User::factory()->create([
            'email' => 'company@example.com',
        ]);
        $companyUser->roles()->attach($companyRole);
        $this->companyToken = $companyUser->createToken('test-token')->plainTextToken;

        $this->company = Company::factory()->create([
            'user_id' => $companyUser->id
        ]);

        // Create labour user
        $labourUser = User::factory()->create([
            'email' => 'labour@example.com',
        ]);
        $labourUser->roles()->attach($labourRole);
        $this->labourToken = $labourUser->createToken('test-token')->plainTextToken;

        // Create labour record linked to company
        $this->labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'user_id' => $labourUser->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_create_job_post()
    {
        $jobData = [
            'title' => 'Software Developer',
            'description' => 'Looking for experienced software developer',
            'requirements' => 'PHP, Laravel, MySQL experience required',
            'location' => 'Mumbai',
            'salary_min' => 30000,
            'salary_max' => 60000,
            'job_type' => 'full_time',
            'experience_level' => 'mid_level',
            'is_active' => true,
            'application_deadline' => now()->addDays(30)->format('Y-m-d'),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/job-posts', $jobData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'description',
                    'company_id',
                    'created_at'
                ]
            ]);

        $this->assertDatabaseHas('job_posts', [
            'title' => 'Software Developer',
            'company_id' => $this->company->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_list_own_job_posts()
    {
        JobPost::factory()->count(3)->create(['company_id' => $this->company->id]);
        JobPost::factory()->count(2)->create(); // Other companies' posts

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/job-posts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'description', 'company_id']
                ]
            ]);

        $this->assertCount(3, $response->json('data'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_view_job_posts()
    {
        JobPost::factory()->count(5)->create(['is_active' => true]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->getJson('/api/v1/general/job-posts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'description']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_apply_for_job()
    {
        // Create a company first
        $company = Company::factory()->create();

        $jobPost = JobPost::factory()->create([
            'company_id' => $company->id,
            'is_active' => true
        ]);

        $applicationData = [
            'job_post_id' => $jobPost->id,
            'cover_letter' => 'I am very interested in this position',
            'additional_info' => json_encode([
                'expected_salary' => 50000,
                'availability' => now()->addDays(30)->format('Y-m-d')
            ]),
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->postJson('/api/v1/labour/job-applications', $applicationData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'job_post_id',
                    'labour_id',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('job_applications', [
            'job_post_id' => $jobPost->id,
            'labour_id' => $this->labour->id,
            'status' => 'pending'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_view_job_applications()
    {
        $jobPost = JobPost::factory()->create(['company_id' => $this->company->id]);
        JobApplication::factory()->count(3)->create(['job_post_id' => $jobPost->id]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/job-applications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'job_post_id', 'labour_id', 'status']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_view_own_job_applications()
    {
        JobApplication::factory()->count(2)->create(['labour_id' => $this->labour->id]);
        JobApplication::factory()->count(1)->create(); // Other user's application

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->getJson('/api/v1/labour/job-applications');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'job_post_id', 'status']
                ]
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function job_post_validation_works()
    {
        $invalidData = [
            'title' => '', // Required field empty
            'description' => 'Valid description',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/job-posts', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['title']
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function job_application_validation_works()
    {
        $invalidData = [
            'job_post_id' => 999, // Non-existent job post
            'cover_letter' => 'Valid cover letter',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->postJson('/api/v1/labour/job-applications', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }
}

