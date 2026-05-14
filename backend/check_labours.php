<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

try {
    $labourCount = \App\Models\Labour::count();
    echo "Total Labours: " . $labourCount . "\n";

    if ($labourCount > 0) {
        $labours = \App\Models\Labour::take(5)->get();
        echo "\nFirst 5 Labours:\n";
        foreach ($labours as $labour) {
            echo "- ID: {$labour->id}, Name: {$labour->name}, Email: {$labour->email}, Status: {$labour->status}\n";
        }
    } else {
        echo "No labours found in database.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
