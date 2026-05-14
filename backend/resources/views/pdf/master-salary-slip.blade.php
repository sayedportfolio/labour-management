<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Master Salary Slip - {{ $company->name ?? 'Company' }} - {{ $month_year }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            line-height: 1.4;
            margin: 0;
            padding: 15px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .company-name {
            font-size: 20px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .company-details {
            font-size: 9px;
            color: #666;
        }

        .report-title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin: 15px 0;
        }

        .summary-section {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }

        .summary-item {
            display: table-cell;
            width: 25%;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
            background-color: #f9f9f9;
        }

        .summary-label {
            font-size: 8px;
            color: #666;
            margin-bottom: 2px;
        }

        .summary-value {
            font-size: 12px;
            font-weight: bold;
            color: #333;
        }

        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            font-size: 8px;
        }

        .salary-table th,
        .salary-table td {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: left;
            vertical-align: top;
        }

        .salary-table th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 7px;
            text-align: center;
        }

        .amount-column {
            text-align: right;
            width: 60px;
        }

        .employee-column {
            width: 120px;
        }

        .transaction-column {
            width: 100px;
        }

        .status-column {
            width: 50px;
            text-align: center;
        }

        .total-row {
            font-weight: bold;
            background-color: #e8f4f8;
        }

        .total-row td {
            font-size: 9px;
        }

        .grand-total {
            font-size: 12px;
            font-weight: bold;
            background-color: #d4edda;
        }

        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #666;
        }

        .page-break {
            page-break-before: always;
        }

        .no-data {
            text-align: center;
            padding: 20px;
            font-style: italic;
            color: #666;
        }

        .small-text {
            font-size: 7px;
        }

        .status-badge {
            padding: 2px 4px;
            border-radius: 3px;
            font-size: 6px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-paid {
            background-color: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="company-name">{{ $company->name ?? 'Company Name' }}</div>
        <div class="company-details">
            {{ $company->address ?? '' }}<br>
            Phone: {{ $company->phone ?? '' }} | Email: {{ $company->email ?? '' }}
        </div>
    </div>

    <div class="report-title">MASTER SALARY SLIP REPORT - {{ $month_year }}</div>

    <div class="summary-section">
        <div class="summary-item">
            <div class="summary-label">Total Labours</div>
            <div class="summary-value">{{ $salaryRecords->count() }}</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Gross Salary</div>
            <div class="summary-value">₹ {{ number_format($totals['gross_salary'], 2) }}</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Deductions</div>
            <div class="summary-value">₹ {{ number_format($totals['total_deductions'], 2) }}</div>
        </div>
        <div class="summary-item">
            <div class="summary-label">Total Net Salary</div>
            <div class="summary-value">₹ {{ number_format($totals['net_salary'], 2) }}</div>
        </div>
    </div>

    @if($salaryRecords->count() > 0)
    <table class="salary-table">
        <thead>
            <tr>
                <th class="employee-column">Employee Details</th>
                <th class="transaction-column">Transaction ID</th>
                <th class="status-column">Status</th>
                <th>Working Days</th>
                <th>Present</th>
                <th>Absent</th>
                <th>Basic Salary</th>
                <th>Overtime</th>
                <th>Gross Salary</th>
                <th>PF (12%)</th>
                <th>ESI (0.75%)</th>
                <th>Total Deductions</th>
                <th class="amount-column">Net Salary</th>
            </tr>
        </thead>
        <tbody>
            @foreach($salaryRecords as $record)
            <tr>
                <td>
                    <div><strong>{{ $record->labour->employee_id ?? 'N/A' }}</strong></div>
                    <div class="small-text">{{ $record->labour->full_name }}</div>
                    <div class="small-text">{{ $record->labour->designation ?? 'Labour' }}</div>
                </td>
                <td class="transaction-column">
                    {{ $record->transaction_id ?? 'N/A' }}
                </td>
                <td class="status-column">
                    <span class="status-badge status-{{ $record->status }}">
                        {{ ucfirst($record->status) }}
                    </span>
                </td>
                <td>{{ $record->total_working_days }}</td>
                <td>{{ $record->present_days }}</td>
                <td>{{ $record->absent_days }}</td>
                <td class="amount-column">{{ number_format($record->basic_salary, 2) }}</td>
                <td class="amount-column">{{ number_format($record->overtime_amount, 2) }}</td>
                <td class="amount-column">{{ number_format($record->gross_salary, 2) }}</td>
                <td class="amount-column">{{ number_format($record->pf_employee_contribution, 2) }}</td>
                <td class="amount-column">{{ number_format($record->esi_employee_contribution, 2) }}</td>
                <td class="amount-column">{{ number_format($record->total_deductions, 2) }}</td>
                <td class="amount-column"><strong>{{ number_format($record->net_salary, 2) }}</strong></td>
            </tr>
            @endforeach

            <!-- Totals Row -->
            <tr class="total-row">
                <td colspan="6"><strong>TOTAL</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['basic_salary'], 2) }}</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['overtime_amount'], 2) }}</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['gross_salary'], 2) }}</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['pf_contribution'], 2) }}</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['esi_contribution'], 2) }}</strong></td>
                <td class="amount-column"><strong>{{ number_format($totals['total_deductions'], 2) }}</strong></td>
                <td class="amount-column grand-total"><strong>{{ number_format($totals['net_salary'], 2) }}</strong></td>
            </tr>
        </tbody>
    </table>
    @else
    <div class="no-data">
        No salary records found for the selected month.
    </div>
    @endif

    <div class="footer">
        <p><strong>Report Generated:</strong> {{ now()->format('d/m/Y H:i:s') }}</p>
        <p><strong>Period:</strong> {{ $month_year }}</p>
        <p><strong>Total Records:</strong> {{ $salaryRecords->count() }}</p>
        <p>This is a computer-generated report and does not require signature.</p>
    </div>
</body>

</html>