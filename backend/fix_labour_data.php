<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    // Get the demo company
    $company = \App\Models\Company::where('email', 'company@demo.com')->first();

    if (!$company) {
        echo "Demo company not found\n";
        exit;
    }

    echo "Found company: {$company->name} (ID: {$company->id})\n";

    // Update existing labours to have the correct employer
    $existingLabours = \App\Models\Labour::all();
    echo "Found {$existingLabours->count()} existing labours\n";

    foreach ($existingLabours as $labour) {
        $labour->update([
            'current_employer_id' => $company->id,
            'is_active' => true,
            'first_name' => $labour->first_name ?: 'Demo',
            'last_name' => $labour->last_name ?: 'Labour',
            'email' => $labour->email ?: "labour{$labour->id}@demo.com",
            'phone' => $labour->phone ?: '+91-98765432' . $labour->id,
        ]);
        echo "Updated labour ID {$labour->id}: {$labour->first_name} {$labour->last_name}\n";
    }

    // Verify the updates
    $updatedLabours = \App\Models\Labour::where('current_employer_id', $company->id)->get();
    echo "\nUpdated labours for company {$company->id}: {$updatedLabours->count()}\n";

    foreach ($updatedLabours as $labour) {
        echo "- ID: {$labour->id}, Name: {$labour->first_name} {$labour->last_name}, Active: {$labour->is_active}\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
