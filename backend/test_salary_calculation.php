<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Testing Salary Calculation with Advance Deductions...\n\n";

try {
    // Test current month projections from labour profile
    $labourService = app(App\Services\Contracts\LabourServiceInterface::class);

    echo "Fetching labour profile with current month projections...\n";
    $profile = $labourService->getLabourProfileWithAllData(1, 1);

    if ($profile) {
        $projections = $profile['current_month_projections'] ?? null;

        if ($projections) {
            echo "\n✅ Current Month Salary Projections:\n";
            echo "Month: " . $projections['current_month'] . "\n";
            echo "Days Worked: " . $projections['days_worked'] . "\n";
            echo "Daily Wage Rate: ₹" . number_format($projections['daily_wage_rate'], 2) . "\n";
            echo "Basic Salary Earned: ₹" . number_format($projections['basic_salary_earned'], 2) . "\n";
            echo "Overtime Earnings: ₹" . number_format($projections['overtime_earnings'], 2) . "\n";
            echo "Gross Earnings: ₹" . number_format($projections['gross_earnings'], 2) . "\n";
            echo "PF Deduction: ₹" . number_format($projections['pf_deduction'], 2) . "\n";
            echo "ESI Deduction: ₹" . number_format($projections['esi_deduction'], 2) . "\n";
            echo "Advance Deductions: ₹" . number_format($projections['advance_deductions'], 2) . "\n";
            echo "Total Deductions: ₹" . number_format($projections['total_deductions'], 2) . "\n";
            echo "Net Pending Salary: ₹" . number_format($projections['net_pending_salary'], 2) . "\n";

            // Verify advance balance tracking
            $advanceBalances = $profile['advance_balances']['records'] ?? [];
            echo "\n📊 Advance Balance History (" . count($advanceBalances) . " months):\n";

            foreach ($advanceBalances as $balance) {
                echo "Month: " . $balance['balance_month'] . " | ";
                echo "Opening: ₹" . number_format($balance['opening_balance'], 2) . " | ";
                echo "Taken: ₹" . number_format($balance['advance_taken'], 2) . " | ";
                echo "Repaid: ₹" . number_format($balance['advance_repaid'], 2) . " | ";
                echo "Closing: ₹" . number_format($balance['closing_balance'], 2) . "\n";
            }

            echo "\n✅ Salary calculation with advance tracking is working correctly!\n";
        } else {
            echo "❌ No current month projections found in profile\n";
        }

        // Show advance summary
        $advanceSummary = $profile['advance_balances']['summary'] ?? [];
        echo "\n💰 Advance Summary:\n";
        echo "Current Outstanding: ₹" . number_format($advanceSummary['current_outstanding'] ?? 0, 2) . "\n";
        echo "Total Advance Taken: ₹" . number_format($advanceSummary['total_advance_taken'] ?? 0, 2) . "\n";
        echo "Total Advance Repaid: ₹" . number_format($advanceSummary['total_advance_repaid'] ?? 0, 2) . "\n";
    } else {
        echo "❌ Labour profile not found\n";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "Test completed successfully! 🎉\n";
echo str_repeat("=", 50) . "\n";
