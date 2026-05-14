<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
            line-height: 1.4;
        }

        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #ddd;
            padding: 30px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
        }

        .company-info {
            flex: 1;
        }

        .company-name {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 5px;
        }

        .company-details {
            font-size: 12px;
            line-height: 1.5;
            color: #666;
        }

        .invoice-info {
            text-align: right;
            min-width: 200px;
        }

        .invoice-title {
            font-size: 28px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
        }

        .invoice-details {
            font-size: 14px;
            line-height: 1.6;
        }

        .invoice-details strong {
            display: inline-block;
            width: 100px;
        }

        .billing-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .billing-info {
            flex: 1;
            margin-right: 20px;
        }

        .client-info {
            flex: 1;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-block {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #007bff;
        }

        .info-block p {
            margin: 5px 0;
            font-size: 13px;
        }

        .description-section {
            margin-bottom: 30px;
        }

        .description-text {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            font-style: italic;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .items-table th {
            background: #007bff;
            color: white;
            padding: 12px;
            text-align: left;
            font-weight: bold;
            font-size: 14px;
        }

        .items-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            font-size: 13px;
        }

        .items-table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totals-section {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 30px;
        }

        .totals-table {
            width: 300px;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 8px 15px;
            border-bottom: 1px solid #ddd;
        }

        .totals-table .total-row {
            background: #007bff;
            color: white;
            font-weight: bold;
            font-size: 16px;
        }

        .salary-details {
            margin-bottom: 30px;
        }

        .salary-summary {
            background: #e8f4fd;
            padding: 20px;
            border-radius: 5px;
            border: 1px solid #b3d9ff;
        }

        .salary-summary h4 {
            margin-top: 0;
            color: #007bff;
            font-size: 18px;
        }

        .salary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
        }

        .salary-item {
            text-align: center;
            padding: 10px;
            background: white;
            border-radius: 3px;
            border: 1px solid #ddd;
        }

        .salary-value {
            font-size: 16px;
            font-weight: bold;
            color: #007bff;
            display: block;
        }

        .salary-label {
            font-size: 12px;
            color: #666;
            margin-top: 3px;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-draft {
            background: #ffc107;
            color: #212529;
        }

        .status-sent {
            background: #007bff;
            color: white;
        }

        .status-paid {
            background: #28a745;
            color: white;
        }

        .status-overdue {
            background: #dc3545;
            color: white;
        }

        .status-cancelled {
            background: #6c757d;
            color: white;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            font-size: 12px;
            color: #666;
        }

        .notes {
            margin-top: 20px;
            padding: 15px;
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 5px;
            font-size: 13px;
        }

        @media print {
            body {
                margin: 0;
            }

            .invoice-container {
                box-shadow: none;
                border: none;
            }
        }
    </style>
</head>

<body>
    <div class="invoice-container">
        <!-- Header Section -->
        <div class="header">
            <div class="company-info">
                <div class="company-name">{{ $company->name }}</div>
                <div class="company-details">
                    @if($company->address)
                    {{ $company->address }}<br>
                    @endif
                    @if($company->phone)
                    Phone: {{ $company->phone }}<br>
                    @endif
                    @if($company->email)
                    Email: {{ $company->email }}<br>
                    @endif
                    @if($company->gst_number)
                    GST: {{ $company->gst_number }}<br>
                    @endif
                    @if($company->pan_number)
                    PAN: {{ $company->pan_number }}
                    @endif
                </div>
            </div>

            <div class="invoice-info">
                <div class="invoice-title">INVOICE</div>
                <div class="invoice-details">
                    <strong>Invoice #:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>Date:</strong> {{ $invoice->invoice_date->format('d/m/Y') }}<br>
                    @if($invoice->due_date)
                    <strong>Due Date:</strong> {{ $invoice->due_date->format('d/m/Y') }}<br>
                    @endif
                    <strong>Status:</strong>
                    <span class="status-badge status-{{ $invoice->status }}">
                        {{ ucfirst($invoice->status) }}
                    </span><br>
                    @if($invoice->billing_period)
                    <strong>Period:</strong> {{ \Carbon\Carbon::createFromFormat('Y-m', $invoice->billing_period)->format('M Y') }}
                    @endif
                </div>
            </div>
        </div>

        <!-- Billing Information -->
        @if($type === 'custom')
        <div class="billing-section">
            @if($invoice->client_name || $invoice->client_address)
            <div class="billing-info">
                <div class="section-title">Bill To</div>
                <div class="info-block">
                    @if($invoice->client_name)
                    <p><strong>{{ $invoice->client_name }}</strong></p>
                    @endif
                    @if($invoice->client_address)
                    <p>{{ nl2br($invoice->client_address) }}</p>
                    @endif
                    @if($invoice->client_email)
                    <p><strong>Email:</strong> {{ $invoice->client_email }}</p>
                    @endif
                    @if($invoice->client_phone)
                    <p><strong>Phone:</strong> {{ $invoice->client_phone }}</p>
                    @endif
                    @if($invoice->client_gst)
                    <p><strong>GST:</strong> {{ $invoice->client_gst }}</p>
                    @endif
                </div>
            </div>
            @endif

            <div class="client-info">
                <div class="section-title">Invoice Details</div>
                <div class="info-block">
                    <p><strong>Type:</strong> {{ ucfirst($invoice->invoice_type) }}</p>
                    @if($invoice->reference_type)
                    <p><strong>Reference:</strong> {{ ucfirst(str_replace('_', ' ', $invoice->reference_type)) }}</p>
                    @endif
                    <p><strong>Currency:</strong> {{ $invoice->currency }}</p>
                    <p><strong>Created:</strong> {{ $invoice->created_at->format('d/m/Y H:i') }}</p>
                    @if($invoice->created_by)
                    <p><strong>Created By:</strong> {{ $invoice->creator->name }}</p>
                    @endif
                </div>
            </div>
        </div>
        @endif

        <!-- Description -->
        @if($invoice->description)
        <div class="description-section">
            <div class="section-title">Description</div>
            <div class="description-text">
                {{ $invoice->description }}
            </div>
        </div>
        @endif

        <!-- Salary Invoice Details -->
        @if($type === 'salary' && isset($salaryRecords))
        <div class="salary-details">
            <div class="section-title">Salary Payment Summary</div>
            <div class="salary-summary">
                <h4>Salary Processing Details</h4>
                <div class="salary-grid">
                    <div class="salary-item">
                        <span class="salary-value">{{ $salaryRecords->count() }}</span>
                        <span class="salary-label">Total Labours</span>
                    </div>
                    <div class="salary-item">
                        <span class="salary-value">{{ number_format($salaryRecords->sum('basic_salary'), 0) }}</span>
                        <span class="salary-label">Basic Salary</span>
                    </div>
                    <div class="salary-item">
                        <span class="salary-value">{{ number_format($salaryRecords->sum('overtime_amount'), 0) }}</span>
                        <span class="salary-label">Overtime Amount</span>
                    </div>
                    <div class="salary-item">
                        <span class="salary-value">{{ number_format($salaryRecords->sum('total_deductions'), 0) }}</span>
                        <span class="salary-label">Total Deductions</span>
                    </div>
                    <div class="salary-item">
                        <span class="salary-value">{{ number_format($salaryRecords->sum('net_salary'), 0) }}</span>
                        <span class="salary-label">Net Payment</span>
                    </div>
                    <div class="salary-item">
                        <span class="salary-value">{{ number_format($invoice->total_amount, 0) }}</span>
                        <span class="salary-label">Invoice Total</span>
                    </div>
                </div>
            </div>

            <table class="items-table">
                <thead>
                    <tr>
                        <th>Employee ID</th>
                        <th>Employee Name</th>
                        <th>Basic Salary</th>
                        <th>Overtime</th>
                        <th>Deductions</th>
                        <th>Net Salary</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($salaryRecords as $salary)
                    <tr>
                        <td>{{ $salary->labour->employee_id ?? 'N/A' }}</td>
                        <td>{{ $salary->labour->full_name }}</td>
                        <td class="text-right">{{ number_format($salary->basic_salary, 2) }}</td>
                        <td class="text-right">{{ number_format($salary->overtime_amount, 2) }}</td>
                        <td class="text-right">{{ number_format($salary->total_deductions, 2) }}</td>
                        <td class="text-right"><strong>{{ number_format($salary->net_salary, 2) }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Custom Invoice Items -->
        @if($type === 'custom' && $invoice->items)
        <div class="items-section">
            <div class="section-title">Invoice Items</div>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th class="text-center">Quantity</th>
                        <th class="text-right">Rate</th>
                        <th class="text-right">Tax (%)</th>
                        <th class="text-right">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($invoice->items as $item)
                    <tr>
                        <td>{{ $item['description'] ?? '' }}</td>
                        <td class="text-center">{{ $item['quantity'] ?? 1 }}</td>
                        <td class="text-right">{{ number_format($item['rate'] ?? 0, 2) }}</td>
                        <td class="text-right">{{ $item['tax_rate'] ?? 0 }}%</td>
                        <td class="text-right">
                            {{ number_format((($item['quantity'] ?? 1) * ($item['rate'] ?? 0)), 2) }}
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <!-- Totals Section -->
        <div class="totals-section">
            <table class="totals-table">
                @if($invoice->subtotal && $invoice->subtotal != $invoice->total_amount)
                <tr>
                    <td><strong>Subtotal:</strong></td>
                    <td class="text-right">{{ $invoice->currency }} {{ number_format($invoice->subtotal, 2) }}</td>
                </tr>
                @endif
                @if($invoice->tax_amount > 0)
                <tr>
                    <td><strong>Tax Amount:</strong></td>
                    <td class="text-right">{{ $invoice->currency }} {{ number_format($invoice->tax_amount, 2) }}</td>
                </tr>
                @endif
                @if($invoice->discount_amount > 0)
                <tr>
                    <td><strong>Discount:</strong></td>
                    <td class="text-right">-{{ $invoice->currency }} {{ number_format($invoice->discount_amount, 2) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td><strong>Total Amount:</strong></td>
                    <td class="text-right">{{ $invoice->currency }} {{ number_format($invoice->total_amount, 2) }}</td>
                </tr>
            </table>
        </div>

        <!-- Notes -->
        @if($invoice->notes)
        <div class="notes">
            <strong>Notes:</strong><br>
            {{ $invoice->notes }}
        </div>
        @endif

        <!-- Footer -->
        <div class="footer">
            <p>Thank you for your business!</p>
            <p>This is a computer-generated invoice. No signature required.</p>
            <p>Generated on: {{ now()->format('d/m/Y H:i:s') }}</p>
        </div>
    </div>
</body>

</html>