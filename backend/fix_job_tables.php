<?php

// Script to fix job tables by adding missing columns
require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

try {
    echo "Checking and fixing job tables...\n";

    // Get schema builder
    $schema = Schema::getFacadeRoot();

    // Check if job_posts table exists
    if (!$schema->hasTable('job_posts')) {
        echo "Creating job_posts table...\n";

        // Create the table with all columns
        $schema->create('job_posts', function ($table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->string('job_type')->default('full_time');
            $table->string('work_location')->nullable();
            $table->decimal('salary_min', 10, 2)->nullable();
            $table->decimal('salary_max', 10, 2)->nullable();
            $table->string('salary_currency', 3)->default('INR');
            $table->string('skill_category')->nullable();
            $table->string('experience_level')->nullable();
            $table->json('required_skills')->nullable();
            $table->integer('vacancies')->default(1);
            $table->date('application_deadline')->nullable();
            $table->enum('status', ['draft', 'published', 'closed', 'cancelled'])->default('draft');
            $table->text('benefits')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['status', 'created_at']);
        });

        echo "✓ job_posts table created\n";
    } else {
        echo "job_posts table exists, checking columns...\n";

        // Add missing columns if they don't exist
        if (!$schema->hasColumn('job_posts', 'skill_category')) {
            $schema->table('job_posts', function ($table) {
                $table->string('skill_category')->nullable()->after('salary_currency');
            });
            echo "✓ Added skill_category column\n";
        }

        if (!$schema->hasColumn('job_posts', 'experience_level')) {
            $schema->table('job_posts', function ($table) {
                $table->string('experience_level')->nullable()->after('skill_category');
            });
            echo "✓ Added experience_level column\n";
        }
    }

    // Check if job_applications table exists
    if (!$schema->hasTable('job_applications')) {
        echo "Creating job_applications table...\n";

        $schema->create('job_applications', function ($table) {
            $table->id();
            $table->foreignId('job_post_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->text('cover_letter')->nullable();
            $table->json('additional_info')->nullable();
            $table->enum('status', ['pending', 'reviewed', 'shortlisted', 'interviewed', 'selected', 'rejected', 'withdrawn'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('applied_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['job_post_id', 'labour_id']);
            $table->index(['job_post_id', 'status']);
            $table->index(['labour_id', 'status']);
            $table->index(['status', 'applied_at']);
        });

        echo "✓ job_applications table created\n";
    } else {
        echo "✓ job_applications table already exists\n";
    }

    echo "Job tables are ready!\n";
    echo "The job module should now work correctly.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
