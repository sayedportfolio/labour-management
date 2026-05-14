<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\Attendance;
use App\Models\LeaveRequest;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AttendanceLeaveManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $companyToken;
    protected $labourToken;
    protected $company;
    protected $labour;

    protected function setUp(): void
    {
        parent::setUp();

        // Create roles first
        $companyRole = Role::factory()->create(['name' => 'company']);
        $labourRole = Role::factory()->create(['name' => 'labour']);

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
        $labourUser = User::factory()->create(['email' => 'labour@example.com']);
        $labourUser->roles()->attach($labourRole);
        $this->labourToken = $labourUser->createToken('test-token')->plainTextToken;

        // Create labour for the company
        $this->labour = Labour::factory()->create([
            'current_employer_id' => $this->company->id,
            'user_id' => $labourUser->id
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_mark_attendance()
    {
        $attendanceData = [
            'labour_id' => $this->labour->id,
            'attendance_date' => now()->format('Y-m-d'),
            'check_in_time' => '09:00:00',
            'check_out_time' => '18:00:00',
            'working_hours' => 8.5,
            'status' => 'present',
            'notes' => 'Regular working day',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/attendance', $attendanceData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'labour_id',
                    'attendance_date',
                    'status',
                    'working_hours'
                ]
            ]);

        $this->assertDatabaseHas('attendances', [
            'labour_id' => $this->labour->id,
            'status' => 'present',
            'working_hours' => 8.5
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_list_attendance_records()
    {
        Attendance::factory()->count(5)->create([
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/attendance');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'labour_id', 'attendance_date', 'status']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_view_own_attendance()
    {
        Attendance::factory()->count(3)->create([
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->getJson('/api/v1/labour/attendance');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'attendance_date', 'status', 'working_hours']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_create_leave_request()
    {
        $leaveData = [
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id,
            'leave_type' => 'sick_leave',
            'start_date' => now()->addDays(1)->format('Y-m-d'),
            'end_date' => now()->addDays(3)->format('Y-m-d'),
            'total_days' => 3,
            'reason' => 'Medical emergency',
            'contact_number' => '9876543210',
            'emergency_contact' => 'John Doe - 9876543211',
            'status' => 'pending',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->postJson('/api/v1/labour/leave-requests', $leaveData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'leave_type',
                    'start_date',
                    'end_date',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('leave_requests', [
            'leave_type' => 'sick_leave',
            'total_days' => 3,
            'status' => 'pending'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_can_list_own_leave_requests()
    {
        LeaveRequest::factory()->count(2)->create([
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->getJson('/api/v1/labour/leave-requests');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'leave_type', 'start_date', 'status']
                ]
            ]);

        $this->assertCount(2, $response->json('data'));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_view_leave_requests()
    {
        LeaveRequest::factory()->count(4)->create([
            'labour_id' => $this->labour->id
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->getJson('/api/v1/company/leave-requests');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'labour_id', 'leave_type', 'status']
                ]
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_manage_labour_advances()
    {
        $advanceData = [
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id,
            'advance_amount' => 5000,
            'total_installments' => 3,
            'advance_date' => now()->format('Y-m-d'),
            'purpose' => 'Medical expenses',
            'status' => 'approved',
            'approved_by' => 1,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/labour-advances', $advanceData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'labour_id',
                    'advance_amount',
                    'status',
                    'total_installments'
                ]
            ]);

        $this->assertDatabaseHas('labour_advances', [
            'labour_id' => $this->labour->id,
            'advance_amount' => 5000,
            'status' => 'approved'
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function company_can_manage_labour_overtime()
    {
        $overtimeData = [
            'company_id' => $this->company->id,
            'labour_id' => $this->labour->id,
            'overtime_date' => now()->format('Y-m-d'),
            'overtime_hours' => 3,
            'hourly_rate' => 150,
            'overtime_amount' => 450,
            'description' => 'Project deadline work',
            'approved_by' => 1,
            'approved_at' => now()->format('Y-m-d'),
            'status' => 'approved',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/labour-overtime', $overtimeData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'labour_id',
                    'overtime_hours',
                    'overtime_amount',
                    'status'
                ]
            ]);

        $this->assertDatabaseHas('labour_overtimes', [
            'labour_id' => $this->labour->id,
            'overtime_hours' => 3,
            'overtime_amount' => 450
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function attendance_validation_works()
    {
        $invalidData = [
            'labour_id' => $this->labour->id,
            'attendance_date' => 'invalid-date',
            'working_hours' => -5, // Invalid negative hours
            'status' => 'invalid_status',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/attendance', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function leave_request_validation_works()
    {
        $invalidData = [
            'leave_type' => 'invalid_type',
            'start_date' => '2023-01-01', // Past date
            'end_date' => '2023-01-01',
            'total_days' => 0,
            'reason' => '',
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->labourToken
        ])->postJson('/api/v1/labour/leave-requests', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function labour_advance_validation_works()
    {
        $invalidData = [
            'labour_id' => $this->labour->id,
            'advance_amount' => -1000, // Invalid negative amount
            'total_installments' => 13, // Invalid period
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->companyToken
        ])->postJson('/api/v1/company/labour-advances', $invalidData);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'message',
                'errors'
            ]);
    }
}

