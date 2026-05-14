<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Monthly Labour Report - {{ $labour->full_name }} - {{ $month }}</title>
    <style>
        @page {
            margin: 1in;
            size: A4;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            line-height: 1.4;
            color: #333;
        }

        .header {
            border-bottom: 3px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 30px;
            text-align: center;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 5px;
        }

        .company-details {
            font-size: 11px;
            color: #666;
            margin-bottom: 15px;
        }

        .report-title {
            font-size: 18px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 10px;
        }

        .report-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin-bottom: 20px;
        }

        .labour-info {
            background: #f8fafc;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #3b82f6;
        }

        .info-grid {
            display: table;
            width: 100%;
        }

        .info-row {
            display: table-row;
        }

        .info-cell {
            display: table-cell;
            padding: 5px 10px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            color: #374151;
            width: 120px;
        }

        .info-value {
            color: #6b7280;
        }

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #1f2937;
            border-bottom: 2px solid #e5e7eb;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }

        .stats-grid {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }

        .stats-row {
            display: table-row;
        }

        .stats-cell {
            display: table-cell;
            padding: 12px;
            text-align: center;
            border: 1px solid #e5e7eb;
        }

        .stats-value {
            font-size: 18px;
            font-weight: bold;
            color: #1f2937;
            margin-bottom: 4px;
        }

        .stats-label {
            font-size: 11px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .financial-summary {
            background: #fef3c7;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            border: 1px solid #f59e0b;
        }

        .summary-grid {
            display: table;
            width: 100%;
        }

        .summary-row {
            display: table-row;
        }

        .summary-cell {
            display: table-cell;
            padding: 8px 15px;
            vertical-align: middle;
        }

        .summary-label {
            font-weight: bold;
            color: #92400e;
        }

        .summary-value {
            text-align: right;
            font-weight: bold;
            font-size: 14px;
            color: #92400e;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 10px;
            color: #9ca3af;
        }

        .generated-date {
            text-align: right;
            font-size: 10px;
            color: #9ca3af;
            margin-bottom: 20px;
        }

        .highlight-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin: 20px 0;
            text-align: center;
        }

        .highlight-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .highlight-value {
            font-size: 24px;
            font-weight: bold;
        }

        .pending-amount {
            color: #dc2626;
        }

        .clear-amount {
            color: #16a34a;
        }

        .paid-status {
            color: #16a34a;
        }

        .pending-status {
            color: #dc2626;
        }

        .warning-status {
            color: #f59e0b;
        }

        .completed-status {
            color: #16a34a;
        }

        .neutral-status {
            color: #6b7280;
        }
    </style>
</head>

<body>
    <!-- Generated Date -->
    <div class="generated-date">
        Generated on: {{ date('F j, Y \a\t g:i A') }}
    </div>

    <!-- Header -->
    <div class="header">
        <div class="company-name">{{ $company->name ?? 'Company Name' }}</div>
        <div class="company-details">
            {{ $company->address ?? 'Company Address' }}<br>
            Phone: {{ $company->phone ?? 'N/A' }} | Email: {{ $company->email ?? 'N/A' }}
        </div>
        <div class="report-title">Monthly Labour Report</div>
        <div class="report-subtitle">
            {{ $labour->full_name }} ({{ $labour->employee_id ?? 'EMP'.$labour->id }}) - {{ $reportData['month_name'] }}
        </div>
    </div>

    <!-- Labour Information -->
    <div class="labour-info">
        <div class="section-title">Labour Information</div>
        <div class="info-grid">
            <div class="info-row">
                <div class="info-cell info-label">Employee ID:</div>
                <div class="info-cell info-value">{{ $labour->employee_id ?? 'EMP'.$labour->id }}</div>
                <div class="info-cell info-label">Designation:</div>
                <div class="info-cell info-value">{{ $labour->designation ?? 'N/A' }}</div>
            </div>
            <div class="info-row">
                <div class="info-cell info-label">Basic Salary:</div>
                <div class="info-cell info-value">₹{{ number_format($reportData['basic_salary_rate'], 2) }}</div>
                <div class="info-cell info-label">Daily Wage Rate:</div>
                <div class="info-cell info-value">₹{{ number_format($reportData['daily_wage_rate'], 2) }}</div>
            </div>
            <div class="info-row">
                <div class="info-cell info-label">Phone:</div>
                <div class="info-cell info-value">{{ $labour->phone ?? 'N/A' }}</div>
                <div class="info-cell info-label">Email:</div>
                <div class="info-cell info-value">{{ $labour->email ?? 'N/A' }}</div>
            </div>
        </div>
    </div>

    <!-- Monthly Summary Highlight -->
    <div class="highlight-box">
        <div class="highlight-title">{{ $reportData['month_name'] }} Summary</div>
        <div class="highlight-value">
            {{ $reportData['days_worked'] }} Days Worked • ₹{{ number_format($reportData['salary_generated'], 2) }} Generated
        </div>
    </div>

    <!-- Attendance Summary -->
    <div class="section">
        <div class="section-title">📅 Attendance Summary</div>
        <div class="stats-grid">
            <div class="stats-row">
                <div class="stats-cell">
                    <div class="stats-value">{{ $reportData['days_worked'] }}</div>
                    <div class="stats-label">Days Worked</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">{{ $reportData['total_present_days'] }}</div>
                    <div class="stats-label">Present Days</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">{{ $reportData['total_half_days'] }}</div>
                    <div class="stats-label">Half Days</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">{{ $reportData['total_absent_days'] }}</div>
                    <div class="stats-label">Absent Days</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">{{ $reportData['total_working_days_in_month'] }}</div>
                    <div class="stats-label">Total Days in Month</div>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stats-row">
                <div class="stats-cell">
                    <div class="stats-value">{{ number_format($reportData['total_working_hours'], 1) }}</div>
                    <div class="stats-label">Total Working Hours</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">{{ number_format($reportData['overtime_hours'], 1) }}</div>
                    <div class="stats-label">Overtime Hours</div>
                </div>
                <div class="stats-cell">
                    <div class="stats-value">₹{{ number_format($reportData['overtime_amount'], 2) }}</div>
                    <div class="stats-label">Overtime Amount</div>
                </div>
                <div class="stats-cell" style="background: #dcfce7; border-color: #16a34a;">
                    <div class="stats-value" style="color: #16a34a;">
                        {{ number_format(($reportData['days_worked'] / $reportData['total_working_days_in_month']) * 100, 1) }}%
                    </div>
                    <div class="stats-label">Attendance Rate</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Financial Summary -->
    <div class="section">
        <div class="section-title">💰 Financial Summary</div>

        <div class="financial-summary">
            <div class="section-title" style="color: #92400e; border-color: #f59e0b; margin-bottom: 15px;">Monthly Financial Overview</div>
            <div class="summary-grid">
                <div class="summary-row">
                    <div class="summary-cell summary-label">Salary Generated:</div>
                    <div class="summary-cell summary-value">₹{{ number_format($reportData['salary_generated'], 2) }}</div>
                </div>
                <div class="summary-row">
                    <div class="summary-cell summary-label">Salary Paid:</div>
                    <div class="summary-cell summary-value">₹{{ number_format($reportData['salary_paid'], 2) }}</div>
                </div>
                <div class="summary-row">
                    <div class="summary-cell summary-label">Pending Salary:</div>
                    <div class="summary-cell summary-value {{ $reportData['pending_salary'] > 0 ? 'pending-amount' : 'clear-amount' }}">
                        ₹{{ number_format($reportData['pending_salary'], 2) }}
                    </div>
                </div>
                <div class="summary-row">
                    <div class="summary-cell summary-label">Advance Taken (This Month):</div>
                    <div class="summary-cell summary-value">₹{{ number_format($reportData['advance_taken_this_month'], 2) }}</div>
                </div>
                <div class="summary-row">
                    <div class="summary-cell summary-label">Previous Pending Advances:</div>
                    <div class="summary-cell summary-value {{ $reportData['previous_pending_advances'] > 0 ? 'pending-amount' : 'clear-amount' }}">
                        ₹{{ number_format($reportData['previous_pending_advances'], 2) }}
                    </div>
                </div>
                <div class="summary-row" style="background: #fbbf24; font-weight: bold;">
                    <div class="summary-cell summary-label">Total Outstanding Amount:</div>
                    <div class="summary-cell summary-value">
                        ₹{{ number_format($reportData['pending_salary'] + $reportData['previous_pending_advances'], 2) }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Detailed Breakdown -->
    <div class="section">
        <div class="section-title">📊 Detailed Breakdown</div>

        <div style="display: table; width: 100%; margin-bottom: 20px;">
            <div style="display: table-row; background: #f3f4f6;">
                <div style="display: table-cell; padding: 10px; font-weight: bold; border: 1px solid #e5e7eb;">Category</div>
                <div style="display: table-cell; padding: 10px; font-weight: bold; border: 1px solid #e5e7eb; text-align: center;">Value</div>
                <div style="display: table-cell; padding: 10px; font-weight: bold; border: 1px solid #e5e7eb; text-align: center;">Status</div>
            </div>
            <div style="display: table-row;">
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb;">Days Worked</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;">{{ $reportData['days_worked'] }} days</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center; color: #16a34a;">✓ Completed</div>
            </div>
            <div style="display: table-row; background: #f9fafb;">
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb;">Overtime Hours</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;">{{ number_format($reportData['overtime_hours'], 1) }} hours</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;" class="{{ $reportData['overtime_hours'] > 0 ? 'completed-status' : 'neutral-status' }}">
                    {{ $reportData['overtime_hours'] > 0 ? '✓ Completed' : '-' }}
                </div>
            </div>
            <div style="display: table-row;">
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb;">Salary Payment</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;">₹{{ number_format($reportData['salary_paid'], 2) }}</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;" class="{{ $reportData['salary_paid'] > 0 ? 'paid-status' : 'pending-status' }}">
                    {{ $reportData['salary_paid'] > 0 ? '✓ Paid' : '⏳ Pending' }}
                </div>
            </div>
            <div style="display: table-row; background: #f9fafb;">
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb;">Advance Status</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;">₹{{ number_format($reportData['previous_pending_advances'], 2) }} pending</div>
                <div style="display: table-cell; padding: 10px; border: 1px solid #e5e7eb; text-align: center;" class="{{ $reportData['previous_pending_advances'] > 0 ? 'warning-status' : 'completed-status' }}">
                    {{ $reportData['previous_pending_advances'] > 0 ? '⚠️ Outstanding' : '✓ Clear' }}
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <div style="margin-bottom: 10px;">
            This is an auto-generated report. Please contact HR for any discrepancies.
        </div>
        <div>
            Report generated by {{ $company->name ?? 'Company' }} Management System on {{ date('F j, Y \a\t g:i A') }}
        </div>
    </div>
</body>

</html>