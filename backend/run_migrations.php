<?php

// Simple script to run pending migrations
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    echo "Running pending migrations...\n";

    // Get the migrator
    $migrator = app('migrator');

    // Run migrations
    $migrator->run(database_path('migrations'), []);

    $ran = $migrator->getRepository()->getRan();

    if (count($ran) > 0) {
        echo "Ran the following migrations:\n";
        foreach ($ran as $migration) {
            echo "  - $migration\n";
        }
    } else {
        echo "No migrations to run.\n";
    }

    echo "Migration process completed successfully!\n";
} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
    exit(1);
}
