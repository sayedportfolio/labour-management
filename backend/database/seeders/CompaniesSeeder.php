<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CompaniesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample companies...');

        // Get the company user ID
        $companyUser = DB::table('users')->where('email', 'company@demo.com')->first();

        if (!$companyUser) {
            $this->command->error('Company user not found. Please run UsersSeeder first.');
            return;
        }

        // Create sample company
        $company = DB::table('companies')->updateOrInsert(
            ['email' => 'info@techsolutions.com'],
            [
                'user_id' => $companyUser->id,
                'name' => 'Tech Solutions Pvt Ltd',
                'email' => 'info@techsolutions.com',
                'phone' => '+91-9876543200',
                'industry' => 'Information Technology',
                'gst_number' => '22AAAAA0000A1Z5',
                'pan_number' => 'AAAAA0000A',
                'address' => '123 Business District',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400001',
                'contact_person' => 'Rajesh Kumar',
                'contact_person_phone' => '+91-9876543211',
                'logo' => null,
                'is_active' => true,
                'settings' => json_encode([
                    'working_hours_start' => '09:00',
                    'working_hours_end' => '18:00',
                    'break_start' => '13:00',
                    'break_end' => '14:00',
                    'weekend_days' => ['saturday', 'sunday'],
                    'holiday_list' => ['2026-01-26', '2026-08-15', '2026-10-02'],
                ]),
                'subscription_expires_at' => now()->addMonths(6),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Assign role to company user
        $companyRole = DB::table('roles')->where('name', 'company')->first();
        if ($companyRole) {
            DB::table('user_roles')->updateOrInsert(
                [
                    'user_id' => $companyUser->id,
                    'role_id' => $companyRole->id,
                ],
                [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // Create company subscription (Professional plan)
        $professionalPlan = DB::table('subscription_plans')->where('slug', 'professional')->first();
        if ($professionalPlan) {
            DB::table('company_subscriptions')->updateOrInsert(
                ['company_id' => $company],
                [
                    'subscription_plan_id' => $professionalPlan->id,
                    'status' => 'active',
                    'trial_ends_at' => null,
                    'current_period_start' => now(),
                    'current_period_end' => now()->addMonth(),
                    'ends_at' => now()->addMonths(6),
                    'current_labour_count' => 0,
                    'max_labour_limit' => $professionalPlan->max_labours,
                    'features_used' => json_encode([]),
                    'auto_renew' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('✅ Created sample company: Tech Solutions Pvt Ltd');
        $this->command->info('   - Linked to company user: company@demo.com');
        $this->command->info('   - Active Professional subscription');
    }
}
