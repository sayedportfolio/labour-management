<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = \App\Models\User::where('email', 'company@demo.com')->first();

if ($user && $user->company) {
    $companyId = $user->company->id;

    // Check configured allowances
    $allowances = \App\Models\SalaryAllowance::byCompany($companyId)->active()->get();
    echo "Configured Allowances for Company $companyId:" . PHP_EOL;
    foreach ($allowances as $allowance) {
        echo "- {$allowance->name}: {$allowance->type}";
        if ($allowance->type === 'fixed') {
            echo " - ₹{$allowance->amount}";
        } else {
            echo " - {$allowance->percentage}% of basic salary";
        }
        echo PHP_EOL;
    }

    // Check attendance records for February 2026
    $febStart = '2026-02-01';
    $febEnd = '2026-02-28';
    $attendanceCount = \App\Models\Attendance::whereHas('labour', function ($q) use ($companyId) {
        $q->where('current_employer_id', $companyId);
    })
        ->whereBetween('attendance_date', [$febStart, $febEnd])
        ->count();

    echo PHP_EOL . "Attendance records for February 2026: $attendanceCount" . PHP_EOL;

    // Check salary records for February 2026
    $febSalaries = \App\Models\SalaryRecord::where('company_id', $companyId)
        ->where('salary_month', '>=', '2026-02-01')
        ->where('salary_month', '<', '2026-03-01')
        ->get();

    echo PHP_EOL . "Salary records for February 2026: " . $febSalaries->count() . PHP_EOL;

    if ($febSalaries->count() > 0) {
        echo "Sample salary record:" . PHP_EOL;
        $sample = $febSalaries->first();
        echo "- Basic Salary: ₹{$sample->basic_salary}" . PHP_EOL;
        echo "- Gross Salary: ₹{$sample->gross_salary}" . PHP_EOL;
        echo "- Net Salary: ₹{$sample->net_salary}" . PHP_EOL;
        echo "- Total Deductions: ₹{$sample->total_deductions}" . PHP_EOL;
    }
} else {
    echo 'User or company not found' . PHP_EOL;
}
