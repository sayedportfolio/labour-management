<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    // Check current count
    $currentCount = \App\Models\Labour::count();
    echo "Current Labour Count: " . $currentCount . "\n";

    // Create some test labours
    $testLabours = [
        [
            'first_name' => 'Rahul',
            'last_name' => 'Sharma',
            'email' => 'rahul.sharma@example.com',
            'phone' => '+91-9876543210',
            'is_active' => true,
            'current_employer_id' => 1, // Assuming company ID 1 exists
        ],
        [
            'first_name' => 'Priya',
            'last_name' => 'Patel',
            'email' => 'priya.patel@example.com',
            'phone' => '+91-9876543211',
            'is_active' => true,
            'current_employer_id' => 1,
        ],
        [
            'first_name' => 'Amit',
            'last_name' => 'Kumar',
            'email' => 'amit.kumar@example.com',
            'phone' => '+91-9876543212',
            'is_active' => true,
            'current_employer_id' => 1,
        ],
        [
            'first_name' => 'Sneha',
            'last_name' => 'Gupta',
            'email' => 'sneha.gupta@example.com',
            'phone' => '+91-9876543213',
            'is_active' => true,
            'current_employer_id' => 1,
        ],
        [
            'first_name' => 'Vikram',
            'last_name' => 'Singh',
            'email' => 'vikram.singh@example.com',
            'phone' => '+91-9876543214',
            'is_active' => true,
            'current_employer_id' => 1,
        ],
    ];

    $createdCount = 0;
    foreach ($testLabours as $labourData) {
        try {
            \App\Models\Labour::create($labourData);
            $createdCount++;
            echo "Created: {$labourData['first_name']} {$labourData['last_name']}\n";
        } catch (Exception $e) {
            echo "Failed to create {$labourData['first_name']} {$labourData['last_name']}: " . $e->getMessage() . "\n";
        }
    }

    $finalCount = \App\Models\Labour::count();
    echo "\nFinal Labour Count: " . $finalCount . "\n";
    echo "Created: $createdCount labours\n";

    if ($finalCount > 0) {
        $labours = \App\Models\Labour::all();
        echo "\nAll Labours:\n";
        foreach ($labours as $labour) {
            echo "- ID: {$labour->id}, Name: {$labour->name}, Email: {$labour->email}, Status: {$labour->status}\n";
        }
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
