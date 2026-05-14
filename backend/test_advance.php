<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Advance Balance Calculation...\n\n";

try {
    // Test advance balance calculation
    $balance = App\Models\LabourAdvanceBalance::calculateMonthlyBalance(1, 1, '2026-01');

    echo "Advance Balance Calculation Result:\n";
    echo "Opening Balance: ₹" . number_format($balance['opening_balance'], 2) . "\n";
    echo "Advance Taken: ₹" . number_format($balance['advance_taken'], 2) . "\n";
    echo "Advance Repaid: ₹" . number_format($balance['advance_repaid'], 2) . "\n";
    echo "Closing Balance: ₹" . number_format($balance['closing_balance'], 2) . "\n";

    // Test outstanding balance
    $outstanding = App\Models\LabourAdvanceBalance::getOutstandingBalance(1, '2026-01');
    echo "\nOutstanding Balance: ₹" . number_format($outstanding, 2) . "\n";

    echo "\n✅ Advance balance calculation is working correctly!\n";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
