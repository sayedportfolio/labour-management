<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample users...');

        // Create super admin user
        $superAdmin = DB::table('users')->updateOrInsert(
            ['email' => 'admin@labourmanagement.com'],
            [
                'name' => 'Super Administrator',
                'email' => 'admin@labourmanagement.com',
                'password' => Hash::make('admin123'),
                'phone' => '+91-9876543210',
                'role' => 'super_admin',
                'is_active' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Create sample company user
        $companyUser = DB::table('users')->updateOrInsert(
            ['email' => 'company@demo.com'],
            [
                'name' => 'Rajesh Kumar',
                'email' => 'company@demo.com',
                'password' => Hash::make('company123'),
                'phone' => '+91-9876543211',
                'role' => 'company',
                'is_active' => true,
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // Create sample labour users
        $labours = [
            [
                'name' => 'Amit Sharma',
                'email' => 'amit.sharma@demo.com',
                'password' => Hash::make('labour123'),
                'phone' => '+91-9876543212',
            ],
            [
                'name' => 'Priya Patel',
                'email' => 'priya.patel@demo.com',
                'password' => Hash::make('labour123'),
                'phone' => '+91-9876543213',
            ],
            [
                'name' => 'Vikram Singh',
                'email' => 'vikram.singh@demo.com',
                'password' => Hash::make('labour123'),
                'phone' => '+91-9876543214',
            ],
            [
                'name' => 'Sneha Reddy',
                'email' => 'sneha.reddy@demo.com',
                'password' => Hash::make('labour123'),
                'phone' => '+91-9876543215',
            ],
            [
                'name' => 'Rahul Verma',
                'email' => 'rahul.verma@demo.com',
                'password' => Hash::make('labour123'),
                'phone' => '+91-9876543216',
            ],
        ];

        foreach ($labours as $labour) {
            DB::table('users')->updateOrInsert(
                ['email' => $labour['email']],
                [
                    'name' => $labour['name'],
                    'email' => $labour['email'],
                    'password' => $labour['password'],
                    'phone' => $labour['phone'],
                    'role' => 'labour',
                    'is_active' => true,
                    'email_verified_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command->info('✅ Created sample users:');
        $this->command->info('   - 1 Super Admin (admin@labourmanagement.com / admin123)');
        $this->command->info('   - 1 Company User (company@demo.com / company123)');
        $this->command->info('   - 5 Labour Users (***@demo.com / labour123)');
    }
}
