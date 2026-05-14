<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPlansSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('Creating subscription plans...');

        $plans = [
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Perfect for small businesses just getting started with labour management',
                'price' => 999.00, // ₹999/month
                'currency' => 'INR',
                'billing_cycle' => 'monthly',
                'max_labours' => 25,
                'max_companies' => 1,
                'features' => json_encode([
                    'Basic labour management',
                    'Attendance tracking',
                    'Salary processing',
                    'Basic compliance reports',
                    'Email support',
                    'Mobile app access'
                ]),
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 1,
                'trial_days' => 14,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Professional',
                'slug' => 'professional',
                'description' => 'Ideal for growing businesses with advanced compliance needs',
                'price' => 2499.00, // ₹2499/month
                'currency' => 'INR',
                'billing_cycle' => 'monthly',
                'max_labours' => 100,
                'max_companies' => 1,
                'features' => json_encode([
                    'Everything in Starter',
                    'Advanced payroll processing',
                    'GST & PF/ESI compliance',
                    'Excel export for filings',
                    'Document management',
                    'Leave management',
                    'Priority support',
                    'API access'
                ]),
                'is_popular' => true,
                'is_active' => true,
                'sort_order' => 2,
                'trial_days' => 30,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Enterprise',
                'slug' => 'enterprise',
                'description' => 'Complete solution for large organizations with multi-company support',
                'price' => 4999.00, // ₹4999/month
                'currency' => 'INR',
                'billing_cycle' => 'monthly',
                'max_labours' => 500,
                'max_companies' => 5,
                'features' => json_encode([
                    'Everything in Professional',
                    'Multi-company management',
                    'Advanced analytics & reporting',
                    'Custom integrations',
                    'Dedicated account manager',
                    'Phone & email support',
                    'Custom training',
                    'SLA guarantee'
                ]),
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 3,
                'trial_days' => 45,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Annual Starter',
                'slug' => 'starter-annual',
                'description' => 'Annual plan for Starter - Save 20%',
                'price' => 9599.00, // ₹9599/year (₹799.92/month)
                'currency' => 'INR',
                'billing_cycle' => 'yearly',
                'max_labours' => 25,
                'max_companies' => 1,
                'features' => json_encode([
                    'All Starter features',
                    '20% savings vs monthly',
                    'Priority support during business hours'
                ]),
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 4,
                'trial_days' => 14,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Annual Professional',
                'slug' => 'professional-annual',
                'description' => 'Annual plan for Professional - Save 25%',
                'price' => 22499.00, // ₹22499/year (₹1874.92/month)
                'currency' => 'INR',
                'billing_cycle' => 'yearly',
                'max_labours' => 100,
                'max_companies' => 1,
                'features' => json_encode([
                    'All Professional features',
                    '25% savings vs monthly',
                    'Dedicated support channel'
                ]),
                'is_popular' => false,
                'is_active' => true,
                'sort_order' => 5,
                'trial_days' => 30,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($plans as $plan) {
            DB::table('subscription_plans')->updateOrInsert(
                ['slug' => $plan['slug']],
                $plan
            );
        }

        $this->command->info('✅ Created ' . count($plans) . ' subscription plans');
    }
}
