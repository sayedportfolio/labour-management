<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LaboursSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating sample labour profiles...');

        // Get the company
        $company = DB::table('companies')->where('email', 'info@techsolutions.com')->first();

        if (!$company) {
            $this->command->error('Company not found. Please run CompaniesSeeder first.');
            return;
        }

        // Labour data with corresponding user emails
        $labours = [
            [
                'user_email' => 'amit.sharma@demo.com',
                'first_name' => 'Amit',
                'last_name' => 'Sharma',
                'phone' => '+91-9876543212',
                'date_of_birth' => '1995-06-15',
                'aadhaar_number' => '123456789012',
                'pan_number' => 'AAAAA1234A',
                'address' => '45 Worker Colony',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400002',
                'emergency_contact_name' => 'Sunita Sharma',
                'emergency_contact_phone' => '+91-9876543213',
                'bank_account_number' => '1234567890',
                'bank_ifsc_code' => 'HDFC0000123',
                'bank_name' => 'HDFC Bank',
                'skills' => ['PHP', 'Laravel', 'JavaScript'],
                'experience' => '3 years software development',
                'daily_wage_rate' => 1500.00,
            ],
            [
                'user_email' => 'priya.patel@demo.com',
                'first_name' => 'Priya',
                'last_name' => 'Patel',
                'phone' => '+91-9876543213',
                'date_of_birth' => '1998-03-20',
                'aadhaar_number' => '234567890123',
                'pan_number' => 'BBBBB2345B',
                'address' => '78 Staff Quarters',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400003',
                'emergency_contact_name' => 'Rajesh Patel',
                'emergency_contact_phone' => '+91-9876543214',
                'bank_account_number' => '2345678901',
                'bank_ifsc_code' => 'SBI0000456',
                'bank_name' => 'State Bank of India',
                'skills' => ['React', 'Node.js', 'MongoDB'],
                'experience' => '2 years full-stack development',
                'daily_wage_rate' => 1400.00,
            ],
            [
                'user_email' => 'vikram.singh@demo.com',
                'first_name' => 'Vikram',
                'last_name' => 'Singh',
                'phone' => '+91-9876543214',
                'date_of_birth' => '1992-11-10',
                'aadhaar_number' => '345678901234',
                'pan_number' => 'CCCCC3456C',
                'address' => '12 Labour Camp',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400004',
                'emergency_contact_name' => 'Meera Singh',
                'emergency_contact_phone' => '+91-9876543215',
                'bank_account_number' => '3456789012',
                'bank_ifsc_code' => 'ICIC0000789',
                'bank_name' => 'ICICI Bank',
                'skills' => ['Python', 'Django', 'PostgreSQL'],
                'experience' => '5 years backend development',
                'daily_wage_rate' => 1800.00,
            ],
            [
                'user_email' => 'sneha.reddy@demo.com',
                'first_name' => 'Sneha',
                'last_name' => 'Reddy',
                'phone' => '+91-9876543215',
                'date_of_birth' => '1997-08-25',
                'aadhaar_number' => '456789012345',
                'pan_number' => 'DDDDD4567D',
                'address' => '90 Employee Housing',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400005',
                'emergency_contact_name' => 'Venkat Reddy',
                'emergency_contact_phone' => '+91-9876543216',
                'bank_account_number' => '4567890123',
                'bank_ifsc_code' => 'AXIS0000123',
                'bank_name' => 'Axis Bank',
                'skills' => ['UI/UX Design', 'Figma', 'Adobe XD'],
                'experience' => '4 years design and frontend',
                'daily_wage_rate' => 1600.00,
            ],
            [
                'user_email' => 'rahul.verma@demo.com',
                'first_name' => 'Rahul',
                'last_name' => 'Verma',
                'phone' => '+91-9876543216',
                'date_of_birth' => '1994-12-05',
                'aadhaar_number' => '567890123456',
                'pan_number' => 'EEEEE5678E',
                'address' => '56 Worker Village',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400006',
                'emergency_contact_name' => 'Kavita Verma',
                'emergency_contact_phone' => '+91-9876543217',
                'bank_account_number' => '5678901234',
                'bank_ifsc_code' => 'PNB0000567',
                'bank_name' => 'Punjab National Bank',
                'skills' => ['DevOps', 'AWS', 'Docker', 'Kubernetes'],
                'experience' => '3 years infrastructure and deployment',
                'daily_wage_rate' => 1700.00,
            ],
        ];

        foreach ($labours as $labourData) {
            // Get the user
            $user = DB::table('users')->where('email', $labourData['user_email'])->first();

            if ($user) {
                // Create labour profile
                $labour = DB::table('labours')->updateOrInsert(
                    ['user_id' => $user->id],
                    [
                        'user_id' => $user->id,
                        'first_name' => $labourData['first_name'],
                        'last_name' => $labourData['last_name'],
                        'email' => $labourData['user_email'],
                        'phone' => $labourData['phone'],
                        'date_of_birth' => $labourData['date_of_birth'],
                        'aadhaar_number' => $labourData['aadhaar_number'],
                        'pan_number' => $labourData['pan_number'],
                        'address' => $labourData['address'],
                        'city' => $labourData['city'],
                        'state' => $labourData['state'],
                        'pincode' => $labourData['pincode'],
                        'emergency_contact_name' => $labourData['emergency_contact_name'],
                        'emergency_contact_phone' => $labourData['emergency_contact_phone'],
                        'bank_account_number' => $labourData['bank_account_number'],
                        'bank_ifsc_code' => $labourData['bank_ifsc_code'],
                        'bank_name' => $labourData['bank_name'],
                        'profile_photo' => null,
                        'skills' => json_encode($labourData['skills']),
                        'experience' => $labourData['experience'],
                        'daily_wage_rate' => $labourData['daily_wage_rate'],
                        'is_verified' => true,
                        'is_active' => true,
                        'verified_at' => now(),
                        'current_employer_id' => $company->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );

                // Assign labour role
                $labourRole = DB::table('roles')->where('name', 'labour')->first();
                if ($labourRole) {
                    DB::table('user_roles')->updateOrInsert(
                        [
                            'user_id' => $user->id,
                            'role_id' => $labourRole->id,
                        ],
                        [
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }
        }

        $this->command->info('✅ Created ' . count($labours) . ' sample labour profiles');
        $this->command->info('   - All linked to Tech Solutions Pvt Ltd');
        $this->command->info('   - Complete KYC and banking information');
        $this->command->info('   - Skills and experience documented');
    }
}
