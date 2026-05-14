<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Salary Slip - {{ $month_year }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .company-name {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .company-details {
            font-size: 10px;
            color: #666;
        }

        .salary-slip-title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
        }

        .employee-details,
        .salary-details {
            width: 48%;
            display: inline-block;
            vertical-align: top;
            margin-bottom: 20px;
        }

        .employee-details {
            margin-right: 4%;
        }

        .detail-row {
            margin-bottom: 5px;
        }

        .detail-label {
            font-weight: bold;
            display: inline-block;
            width: 120px;
        }

        .detail-value {
            display: inline-block;
        }

        .salary-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .salary-table th,
        .salary-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }

        .salary-table th {
            background-color: #f5f5f5;
            font-weight: bold;
        }

        .amount-column {
            text-align: right;
            width: 100px;
        }

        .total-row {
            font-weight: bold;
            background-color: #f9f9f9;
        }

        .net-salary {
            font-size: 14px;
            font-weight: bold;
            text-align: center;
            margin: 20px 0;
            padding: 10px;
            background-color: #e8f4f8;
            border: 1px solid #bee5eb;
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 10px;
            color: #666;
        }

        .signature-section {
            margin-top: 40px;
            display: table;
            width: 100%;
        }

        .signature-box {
            display: table-cell;
            width: 30%;
            text-align: center;
            vertical-align: top;
        }

        .signature-line {
            border-top: 1px solid #333;
            margin-top: 40px;
            padding-top: 5px;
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

    <div class="salary-slip-title">SALARY SLIP - {{ $month_year }}</div>

    <div class="employee-details">
        <div class="detail-row">
            <span class="detail-label">Employee ID:</span>
            <span class="detail-value">{{ $labour->employee_id }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Employee Name:</span>
            <span class="detail-value">{{ $labour->full_name }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Department:</span>
            <span class="detail-value">{{ $labour->department ?? 'N/A' }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Designation:</span>
            <span class="detail-value">{{ $labour->designation ?? 'Labour' }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Bank Account:</span>
            <span class="detail-value">{{ $labour->bank_account_number ? '****' . substr($labour->bank_account_number, -4) : 'N/A' }}</span>
        </div>
    </div>

    <div class="salary-details">
        <div class="detail-row">
            <span class="detail-label">Working Days:</span>
            <span class="detail-value">{{ $salary->total_working_days }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Present Days:</span>
            <span class="detail-value">{{ $salary->present_days }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Absent Days:</span>
            <span class="detail-value">{{ $salary->absent_days }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Working Hours:</span>
            <span class="detail-value">{{ $salary->working_hours }}</span>
        </div>
        <div class="detail-row">
            <span class="detail-label">Overtime Hours:</span>
            <span class="detail-value">{{ $salary->overtime_hours }}</span>
        </div>
    </div>

    <table class="salary-table">
        <thead>
            <tr>
                <th>Description</th>
                <th class="amount-column">Amount (₹)</th>
            </tr>
        </thead>
        <tbody>
            <!-- Basic Salary -->
            <tr>
                <td>Basic Salary</td>
                <td class="amount-column">{{ number_format($salary->basic_salary, 2) }}</td>
            </tr>

            <!-- Dynamic Allowances -->
            @if($salary->allowances && is_array($salary->allowances))
            @foreach($salary->allowances as $allowance)
            <tr>
                <td>{{ $allowance['name'] ?? 'Allowance' }}</td>
                <td class="amount-column">{{ number_format($allowance['amount'] ?? 0, 2) }}</td>
            </tr>
            @endforeach
            @endif

            <!-- Gross Salary -->
            <tr class="total-row">
                <td><strong>Gross Salary</strong></td>
                <td class="amount-column"><strong>{{ number_format($salary->gross_salary, 2) }}</strong></td>
            </tr>

            <!-- Dynamic Deductions -->
            @if($salary->deductions && is_array($salary->deductions))
            @foreach($salary->deductions as $deduction)
            <tr>
                <td>{{ $deduction['name'] ?? 'Deduction' }}</td>
                <td class="amount-column">-{{ number_format($deduction['amount'] ?? 0, 2) }}</td>
            </tr>
            @endforeach
            @endif

            <!-- Total Deductions -->
            <tr class="total-row">
                <td><strong>Total Deductions</strong></td>
                <td class="amount-column"><strong>-{{ number_format($salary->total_deductions, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="net-salary">
        Net Salary: ₹ {{ number_format($salary->net_salary, 2) }}
    </div>

    <div class="signature-section">
        <div class="signature-box">
            <div class="signature-line">
                Employee Signature
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                Supervisor Signature
            </div>
        </div>
        <div class="signature-box">
            <div class="signature-line">
                Authorized Signature
            </div>
        </div>
    </div>

    <div class="footer">
        <p>This is a computer-generated salary slip and does not require signature.</p>
        <p>Generated on: {{ now()->format('d/m/Y H:i:s') }}</p>
    </div>
</body>

</html>