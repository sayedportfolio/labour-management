<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use Laravel\Sanctum\Sanctum;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private $adminToken;
    private $companyToken;
    private $labourToken;
    private $admin;
    private $company;
    private $labour;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles
        $adminRole = Role::factory()->create(['name' => 'super_admin']);
        $companyRole = Role::factory()->create(['name' => 'company']);
        $labourRole = Role::factory()->create(['name' => 'labour']);

        // Create test users with proper role relationships
        $admin = User::factory()->create([
            'email' => 'admin@test.com',
            'name' => 'Super Admin'
        ]);
        $admin->roles()->attach($adminRole);
        $admin->refresh(); // Refresh to load the roles relationship
        $this->admin = $admin;
        $this->adminToken = $admin->createToken('Admin Token')->plainTextToken;

        $company = User::factory()->create([
            'email' => 'company@test.com',
            'name' => 'Company Admin'
        ]);
        $company->roles()->attach($companyRole);
        $company->refresh(); // Refresh to load the roles relationship
        $this->company = $company;
        $this->companyToken = $company->createToken('Company Token')->plainTextToken;

        $labour = User::factory()->create([
            'email' => 'labour@test.com',
            'name' => 'Test Labour'
        ]);
        $labour->roles()->attach($labourRole);
        $labour->refresh(); // Refresh to load the roles relationship
        $this->labour = $labour;
        $this->labourToken = $labour->createToken('Labour Token')->plainTextToken;
    }

    protected function tearDown(): void
    {
        // Clear authentication
        $this->app['auth']->forgetGuards();

        parent::tearDown();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_list_all_users()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'email']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_create_user()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $userData = [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'phone' => '1234567890',
            'role' => 'labour'
        ];

        $response = $this->postJson('/api/v1/admin/users', $userData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'name', 'email']
            ]);

        $this->assertDatabaseHas('users', [
            'name' => 'New User',
            'email' => 'newuser@example.com'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_view_user_details()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $user = User::factory()->create();

        $response = $this->getJson("/api/v1/admin/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => ['id', 'name', 'email']
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_update_user()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $user = User::factory()->create(['name' => 'Old Name']);

        $updateData = [
            'name' => 'Updated Name',
            'phone' => '9876543210'
        ];

        $response = $this->putJson("/api/v1/admin/users/{$user->id}", $updateData);

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'name' => 'Updated Name',
                    'phone' => '9876543210'
                ]
            ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Updated Name',
            'phone' => '9876543210'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_delete_user()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $user = User::factory()->create();

        $response = $this->deleteJson("/api/v1/admin/users/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_admin_cannot_access_admin_routes()
    {
        $user = User::where('email', 'company@test.com')->first();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_user_cannot_access_admin_routes()
    {
        $user = User::where('email', 'labour@test.com')->first();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function user_profile_validation_works()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        $invalidData = [
            'name' => '',
            'email' => 'invalid-email-format',
            'phone' => 'invalid-phone-number'
        ];

        $response = $this->postJson('/api/v1/admin/users', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors' => ['name', 'email']
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function pagination_works_for_user_listing()
    {
        $user = User::where('email', 'admin@test.com')->first();
        Sanctum::actingAs($user);

        User::factory()->count(15)->create();

        $response = $this->getJson('/api/v1/admin/users?per_page=5');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'meta' => ['current_page', 'per_page', 'total']
            ]);

        $responseData = $response->json();
        $this->assertCount(5, $responseData['data']);
        $this->assertEquals(5, $responseData['meta']['per_page']);
    }
}

