<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    echo "=== LABOUR DATA CHECK ===\n\n";

    // Count all labours
    $totalCount = \App\Models\Labour::count();
    echo "Total labours in database: $totalCount\n\n";

    if ($totalCount > 0) {
        // Get first 3 labours
        $labours = \App\Models\Labour::take(3)->get();

        foreach ($labours as $labour) {
            echo "Labour ID: {$labour->id}\n";
            echo "  First Name: {$labour->first_name}\n";
            echo "  Last Name: {$labour->last_name}\n";
            echo "  Full Name: " . ($labour->first_name . ' ' . ($labour->last_name ?? '')) . "\n";
            echo "  Email: {$labour->email}\n";
            echo "  Phone: {$labour->phone}\n";
            echo "  Active: " . ($labour->is_active ? 'Yes' : 'No') . "\n";
            echo "  Employer ID: {$labour->current_employer_id}\n";
            echo "  Created: {$labour->created_at}\n";
            echo "---\n";
        }
    }

    // Check if demo company exists
    $company = \App\Models\Company::where('email', 'company@demo.com')->first();
    if ($company) {
        echo "Demo company found: {$company->name} (ID: {$company->id})\n";

        $companyLabours = \App\Models\Labour::where('current_employer_id', $company->id)->count();
        echo "Labours for demo company: $companyLabours\n";
    } else {
        echo "Demo company NOT found!\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
