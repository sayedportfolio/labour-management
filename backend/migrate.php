<?php

// Simple migration runner
require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    echo "Starting database migration...\n";

    // Run specific migrations
    $migrator = app('migrator');

    // Run the job-related migrations
    $migrations = [
        '2025_12_31_105338_create_job_posts_table',
        '2025_12_31_105405_create_job_applications_table'
    ];

    foreach ($migrations as $migration) {
        $file = database_path('migrations/' . $migration . '.php');
        if (file_exists($file)) {
            echo "Running migration: $migration\n";
            include_once $file;

            $className = str_replace('_', '', ucwords($migration, '_'));
            $instance = new $className();

            if (method_exists($instance, 'up')) {
                $instance->up();
                echo "✓ Migration $migration completed\n";
            }
        } else {
            echo "✗ Migration file not found: $migration\n";
        }
    }

    echo "Migration process completed!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
