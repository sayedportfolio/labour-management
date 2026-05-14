<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating user roles...');

        $roles = [
            [
                'name' => 'super_admin',
                'display_name' => 'Super Administrator',
                'description' => 'Full system access with all permissions',
                'permissions' => json_encode([
                    'manage_users',
                    'manage_companies',
                    'manage_labours',
                    'manage_payroll',
                    'manage_compliance',
                    'manage_settings',
                    'view_reports',
                    'manage_subscriptions'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'company',
                'display_name' => 'Company Administrator',
                'description' => 'Company-specific management access',
                'permissions' => json_encode([
                    'manage_company_profile',
                    'manage_labours',
                    'manage_attendance',
                    'manage_payroll',
                    'view_compliance',
                    'manage_documents',
                    'view_reports'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'labour',
                'display_name' => 'Labour',
                'description' => 'Basic labour access for profile management',
                'permissions' => json_encode([
                    'view_profile',
                    'update_profile',
                    'view_attendance',
                    'view_salary',
                    'apply_jobs',
                    'manage_documents'
                ]),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['name' => $role['name']],
                $role
            );
        }

        $this->command->info('✅ Created ' . count($roles) . ' user roles');
    }
}
