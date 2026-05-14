<?php

// Simple test script to check if job API is working
require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    // Test JobPost model
    echo "Testing JobPost model...\n";
    $jobPosts = App\Models\JobPost::all();
    echo "Found " . $jobPosts->count() . " job posts\n";

    // Test JobPostService
    echo "Testing JobPostService...\n";
    $jobPostService = app(App\Services\Contracts\JobPostServiceInterface::class);
    $paginated = $jobPostService->getPaginated(10);
    echo "Paginated result has " . $paginated->count() . " items\n";

    // Test JobApplication model
    echo "Testing JobApplication model...\n";
    $applications = App\Models\JobApplication::all();
    echo "Found " . $applications->count() . " applications\n";

    echo "All tests passed! Job module is working.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "File: " . $e->getFile() . " Line: " . $e->getLine() . "\n";
}
