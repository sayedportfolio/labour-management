<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SampleDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample business data...');

        // Get company and labours
        $company = DB::table('companies')->where('email', 'info@techsolutions.com')->first();
        $companyUser = DB::table('users')->where('email', 'company@demo.com')->first();

        if (!$company) {
            $this->command->error('Company not found.');
            return;
        }

        $labours = DB::table('labours')->where('current_employer_id', $company->id)->get();

        if ($labours->isEmpty()) {
            $this->command->error('No labours found for the company.');
            return;
        }

        // Create sample attendance data for the last 30 days
        $this->createSampleAttendances($company->id, $labours, $companyUser->id);

        // Create sample salary records for the previous month
        $this->createSampleSalaryRecords($company->id, $labours, $companyUser->id);

        // Create sample notifications
        $this->createSampleNotifications($company->id, $labours, $companyUser->id);

        $this->command->info('✅ Created comprehensive sample business data');
        $this->command->info('   - 30 days of attendance records');
        $this->command->info('   - Salary records for previous month');
        $this->command->info('   - Sample notifications and alerts');
    }

    /**
     * Create sample attendance records
     */
    private function createSampleAttendances($companyId, $labours, $markedBy)
    {
        $attendancesCreated = 0;
        $startDate = now()->subDays(30);

        for ($i = 0; $i < 30; $i++) {
            $date = $startDate->copy()->addDays($i);

            // Skip weekends for most employees
            if ($date->isWeekend()) {
                continue;
            }

            foreach ($labours as $labour) {
                // 95% attendance rate (some absences)
                $isPresent = rand(1, 100) <= 95;

                if ($isPresent) {
                    $checkInHour = rand(9, 10); // 9-10 AM
                    $checkInMinute = rand(0, 59);
                    $checkIn = $date->copy()->setTime($checkInHour, $checkInMinute);

                    $workingHours = rand(7, 9); // 7-9 hours
                    $checkOut = $checkIn->copy()->addHours($workingHours)->addMinutes(rand(0, 59));

                    // Some overtime (10% chance)
                    $overtimeHours = (rand(1, 100) <= 10) ? rand(1, 3) : 0;

                    DB::table('attendances')->insert([
                        'company_id' => $companyId,
                        'labour_id' => $labour->id,
                        'attendance_date' => $date->format('Y-m-d'),
                        'check_in_time' => $checkIn,
                        'check_out_time' => $checkOut,
                        'working_hours' => $workingHours + ($overtimeHours > 0 ? $overtimeHours : 0),
                        'overtime_hours' => $overtimeHours,
                        'status' => $overtimeHours > 0 ? 'present' : 'present',
                        'marked_by_type' => 'manual',
                        'marked_by' => $markedBy,
                        'is_verified' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $attendancesCreated++;
                }
            }
        }

        $this->command->info("   - Created {$attendancesCreated} attendance records");
    }

    /**
     * Create sample salary records
     */
    private function createSampleSalaryRecords($companyId, $labours, $approvedBy)
    {
        $previousMonth = now()->subMonth();
        $salaryRecordsCreated = 0;

        foreach ($labours as $labour) {
            // Calculate salary components
            $basicSalary = $labour->daily_wage_rate * 26; // Assuming 26 working days
            $hra = $basicSalary * 0.4; // 40% of basic
            $conveyance = min(19200, $basicSalary * 0.1); // ₹19,200 max or 10% of basic

            // PF calculations (12% each)
            $pfEmployee = $basicSalary * 0.12;
            $pfEmployer = $basicSalary * 0.12;

            // ESI calculations (0.75% employee, 3.25% employer)
            $esiEmployee = $basicSalary * 0.0075;
            $esiEmployer = $basicSalary * 0.0325;

            $totalEarnings = $basicSalary + $hra + $conveyance;
            $totalDeductions = $pfEmployee + $esiEmployee;
            $netSalary = $totalEarnings - $totalDeductions;

            DB::table('salary_records')->insert([
                'company_id' => $companyId,
                'labour_id' => $labour->id,
                'salary_month' => $previousMonth->format('Y-m-01'),
                'total_working_days' => 26,
                'present_days' => 24, // 2 days absent
                'absent_days' => 2,
                'working_hours' => 208, // 8 hours * 26 days
                'overtime_hours' => 8, // Some overtime
                'basic_salary' => $basicSalary,
                'allowances' => json_encode([
                    [
                        'id' => null,
                        'name' => 'Conveyance Allowance',
                        'type' => 'fixed',
                        'amount' => $conveyance,
                        'calculation_method' => 'fixed'
                    ],
                    [
                        'id' => null,
                        'name' => 'HRA',
                        'type' => 'fixed',
                        'amount' => $hra,
                        'calculation_method' => 'fixed'
                    ],
                    [
                        'id' => null,
                        'name' => 'Overtime Pay',
                        'type' => 'overtime',
                        'amount' => ($labour->daily_wage_rate * 1.5 * 8),
                        'calculation_method' => 'overtime'
                    ]
                ]),
                'deductions' => json_encode([
                    [
                        'id' => null,
                        'name' => 'PF Employee Contribution',
                        'type' => 'pf',
                        'amount' => $pfEmployee,
                        'calculation_method' => 'percentage'
                    ],
                    [
                        'id' => null,
                        'name' => 'ESI Employee Contribution',
                        'type' => 'esi',
                        'amount' => $esiEmployee,
                        'calculation_method' => 'percentage'
                    ]
                ]),
                'gross_salary' => $totalEarnings,
                'total_deductions' => $totalDeductions,
                'net_salary' => $netSalary,
                'status' => 'approved',
                'approved_by' => $approvedBy,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $salaryRecordsCreated++;
        }

        $this->command->info("   - Created {$salaryRecordsCreated} salary records");
    }

    /**
     * Create sample notifications
     */
    private function createSampleNotifications($companyId, $labours, $senderId)
    {
        $notifications = [
            [
                'type' => 'email',
                'event' => 'welcome',
                'recipient_id' => $labours->first()->user_id,
                'sender_id' => $senderId,
                'subject' => 'Welcome to Tech Solutions Pvt Ltd',
                'message' => 'Welcome to our team! Your account has been activated.',
                'status' => 'sent',
                'sent_at' => now()->subDays(25),
            ],
            [
                'type' => 'system',
                'event' => 'salary_processed',
                'recipient_id' => $labours->first()->user_id,
                'sender_id' => $senderId,
                'subject' => 'Salary Processed',
                'message' => 'Your salary for December 2025 has been processed and will be credited soon.',
                'status' => 'sent',
                'sent_at' => now()->subDays(5),
            ],
            [
                'type' => 'email',
                'event' => 'document_verification',
                'recipient_id' => $labours->skip(1)->first()->user_id,
                'sender_id' => $senderId,
                'subject' => 'Document Verification Completed',
                'message' => 'All your submitted documents have been verified successfully.',
                'status' => 'sent',
                'sent_at' => now()->subDays(20),
            ],
            [
                'type' => 'system',
                'event' => 'compliance_reminder',
                'recipient_id' => $senderId,
                'sender_id' => null,
                'subject' => 'GST Filing Due',
                'message' => 'GSTR-3B for December 2025 is due in 5 days. Please prepare the filing.',
                'status' => 'pending',
                'priority' => 'high',
            ],
            [
                'type' => 'system',
                'event' => 'leave_approved',
                'recipient_id' => $labours->skip(2)->first()->user_id,
                'sender_id' => $senderId,
                'subject' => 'Leave Request Approved',
                'message' => 'Your casual leave request for 3 days has been approved.',
                'status' => 'sent',
                'sent_at' => now()->subDays(10),
            ],
        ];

        foreach ($notifications as $notification) {
            DB::table('notifications')->insert([
                'type' => $notification['type'],
                'event' => $notification['event'],
                'recipient_id' => $notification['recipient_id'],
                'sender_id' => $notification['sender_id'] ?? null,
                'subject' => $notification['subject'],
                'message' => $notification['message'],
                'data' => json_encode([]),
                'status' => $notification['status'],
                'sent_at' => $notification['sent_at'] ?? null,
                'priority' => $notification['priority'] ?? 'normal',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->command->info('   - Created ' . count($notifications) . ' sample notifications');
    }
}
