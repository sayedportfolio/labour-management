<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating system settings...');

        $settings = [
            // System-wide settings
            [
                'key' => 'app_name',
                'value' => 'Labour Management System',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Application name displayed throughout the system',
                'is_public' => true,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'app_version',
                'value' => '1.0.0',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Current application version',
                'is_public' => true,
                'is_editable' => false,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'default_timezone',
                'value' => 'Asia/Kolkata',
                'type' => 'string',
                'group' => 'general',
                'description' => 'Default timezone for the application',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'working_days_per_week',
                'value' => '6',
                'type' => 'integer',
                'group' => 'payroll',
                'description' => 'Number of working days in a week',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'working_hours_per_day',
                'value' => '8',
                'type' => 'integer',
                'group' => 'payroll',
                'description' => 'Standard working hours per day',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'overtime_multiplier',
                'value' => '1.5',
                'type' => 'decimal',
                'group' => 'payroll',
                'description' => 'Overtime payment multiplier (1.5x for regular overtime)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'pf_employee_contribution_rate',
                'value' => '12',
                'type' => 'decimal',
                'group' => 'compliance',
                'description' => 'Employee PF contribution rate (12% of basic salary)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'pf_employer_contribution_rate',
                'value' => '12',
                'type' => 'decimal',
                'group' => 'compliance',
                'description' => 'Employer PF contribution rate (12% of basic salary)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'esi_employee_contribution_rate',
                'value' => '0.75',
                'type' => 'decimal',
                'group' => 'compliance',
                'description' => 'Employee ESI contribution rate (0.75% of wages)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'esi_employer_contribution_rate',
                'value' => '3.25',
                'type' => 'decimal',
                'group' => 'compliance',
                'description' => 'Employer ESI contribution rate (3.25% of wages)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'gst_rate',
                'value' => '18',
                'type' => 'decimal',
                'group' => 'compliance',
                'description' => 'Default GST rate for services (18%)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'enable_email_notifications',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'notifications',
                'description' => 'Enable email notifications system-wide',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'enable_sms_notifications',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'notifications',
                'description' => 'Enable SMS notifications system-wide',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'max_file_upload_size',
                'value' => '5242880',
                'type' => 'integer',
                'group' => 'files',
                'description' => 'Maximum file upload size in bytes (5MB)',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'allowed_file_types',
                'value' => 'pdf,doc,docx,jpg,jpeg,png',
                'type' => 'string',
                'group' => 'files',
                'description' => 'Allowed file types for uploads',
                'is_public' => false,
                'is_editable' => true,
                'company_id' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(
                ['key' => $setting['key'], 'company_id' => $setting['company_id']],
                $setting
            );
        }

        $this->command->info('✅ Created ' . count($settings) . ' system settings');
    }
}
