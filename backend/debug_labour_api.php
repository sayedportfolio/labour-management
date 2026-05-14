<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    // Simulate the API request
    $user = \App\Models\User::where('email', 'company@demo.com')->first();

    if (!$user) {
        echo "User not found\n";
        exit;
    }

    echo "User ID: {$user->id}, Role: {$user->role}\n";

    if (!$user->company) {
        echo "No company associated with user\n";
        exit;
    }

    $company = $user->company;
    echo "Company ID: {$company->id}, Name: {$company->name}\n";

    // Check labours for this company
    $labours = \App\Models\Labour::where('current_employer_id', $company->id)->get();
    echo "Labours for company {$company->id}: " . $labours->count() . "\n";

    if ($labours->count() > 0) {
        foreach ($labours as $labour) {
            echo "- ID: {$labour->id}, First: {$labour->first_name}, Last: {$labour->last_name}, Active: {$labour->is_active}, Employer: {$labour->current_employer_id}\n";
        }
    }

    // Test the API controller directly
    $controller = new \App\Http\Controllers\Api\LabourController(
        app(\App\Services\Contracts\LabourServiceInterface::class)
    );

    // Mock request
    $request = new \Illuminate\Http\Request();
    $request->merge(['per_page' => 15]);

    // Set authenticated user
    auth()->login($user);

    echo "\nCalling API controller...\n";
    $response = $controller->index($request);

    if ($response instanceof \Illuminate\Http\JsonResponse) {
        $data = $response->getData(true);
        echo "API Response: " . json_encode($data, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo "API returned non-JSON response\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}
