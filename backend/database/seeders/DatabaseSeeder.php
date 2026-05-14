<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->command->info('🌱 Starting database seeding...');

        // Core system seeders (must run first)
        $this->call([
            RolesSeeder::class,
            SettingsSeeder::class,
            SubscriptionPlansSeeder::class,
        ]);

        // User and company seeders
        $this->call([
            UsersSeeder::class,
            CompaniesSeeder::class,
            LaboursSeeder::class,
        ]);

        // Business data seeders
        $this->call([
            CompanyDocumentsSeeder::class,
            LabourDocumentsSeeder::class,
            SampleDataSeeder::class,
        ]);

        $this->command->info('✅ Database seeding completed successfully!');
    }
}
