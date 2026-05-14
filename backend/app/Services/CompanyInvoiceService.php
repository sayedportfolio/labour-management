<?php

namespace App\Services;

use App\Services\Contracts\CompanyInvoiceServiceInterface;
use App\Repositories\Contracts\CompanyInvoiceRepositoryInterface;
use App\Models\CompanyInvoice;
use App\Models\Company;
use App\Models\SalaryRecord;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CompanyInvoiceService implements CompanyInvoiceServiceInterface
{
    protected $CompanyInvoiceRepository;

    public function __construct(CompanyInvoiceRepositoryInterface $CompanyInvoiceRepository)
    {
        $this->CompanyInvoiceRepository = $CompanyInvoiceRepository;
    }

    public function getAll(): Collection
    {
        return $this->CompanyInvoiceRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->CompanyInvoiceRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->CompanyInvoiceRepository->find($id);
    }

    public function create(array $data)
    {
        // Generate invoice number if not provided
        if (!isset($data['invoice_number']) || empty($data['invoice_number'])) {
            $data['invoice_number'] = CompanyInvoice::generateInvoiceNumber($data['company_id']);
        }

        // Calculate totals for custom invoices
        if (($data['invoice_type'] ?? 'custom') === 'custom' && isset($data['items'])) {
            $totals = CompanyInvoice::calculateTotals($data['items']);
            $data = array_merge($data, $totals);
        }

        $invoice = $this->CompanyInvoiceRepository->create($data);

        // Generate PDF for the invoice
        try {
            $this->generateInvoicePdf($invoice);
        } catch (\Exception $e) {
            Log::error('Failed to generate PDF for invoice', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage()
            ]);
        }

        return $invoice;
    }

    public function update($id, array $data)
    {
        // Recalculate totals for custom invoices if items changed
        if (isset($data['items'])) {
            $totals = CompanyInvoice::calculateTotals($data['items']);
            $data = array_merge($data, $totals);
        }

        $invoice = $this->CompanyInvoiceRepository->update($id, $data);

        // Regenerate PDF if invoice was updated
        if ($invoice) {
            try {
                $this->generateInvoicePdf($invoice);
            } catch (\Exception $e) {
                Log::error('Failed to regenerate PDF for updated invoice', [
                    'invoice_id' => $invoice->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $invoice;
    }

    public function delete($id): bool
    {
        $invoice = $this->findById($id);
        if ($invoice && $invoice->pdf_path) {
            Storage::delete($invoice->pdf_path);
        }

        return $this->CompanyInvoiceRepository->delete($id);
    }

    /**
     * Create automatic salary billing invoice for a month
     */
    public function createSalaryInvoice(int $companyId, string $yearMonth, int $userId): ?CompanyInvoice
    {
        // Get salary records for the month
        $salaryRecords = SalaryRecord::byCompany($companyId)
            ->byMonth($yearMonth)
            ->where('status', 'paid')
            ->get();

        if ($salaryRecords->isEmpty()) {
            return null;
        }

        $totalSalaryAmount = $salaryRecords->sum('net_salary');
        $labourCount = $salaryRecords->count();

        // Create invoice data
        $invoiceData = [
            'company_id' => $companyId,
            'invoice_type' => 'salary',
            'reference_type' => 'salary_batch',
            'reference_id' => $yearMonth,
            'invoice_date' => now()->toDateString(),
            'billing_period' => $yearMonth,
            'description' => "Salary payment for {$labourCount} labours - " . \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->format('F Y'),
            'total_amount' => $totalSalaryAmount,
            'currency' => 'INR',
            'status' => 'draft',
            'notes' => "Automatic invoice generated for salary processing in " . \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->format('F Y'),
            'created_by' => $userId,
        ];

        return $this->create($invoiceData);
    }

    /**
     * Generate PDF for invoice
     */
    public function generateInvoicePdf(CompanyInvoice $invoice): string
    {
        try {
            $company = $invoice->company;

            if ($invoice->invoice_type === 'salary') {
                // Get salary details for salary invoices
                $salaryRecords = SalaryRecord::byCompany($invoice->company_id)
                    ->byMonth($invoice->billing_period)
                    ->where('status', 'paid')
                    ->with('labour')
                    ->get();

                $data = [
                    'invoice' => $invoice,
                    'company' => $company,
                    'salaryRecords' => $salaryRecords,
                    'type' => 'salary',
                ];
            } else {
                // Custom invoice data
                $data = [
                    'invoice' => $invoice,
                    'company' => $company,
                    'type' => 'custom',
                ];
            }

            $pdf = Pdf::loadView('pdf.company-invoice', $data);

            // Generate filename
            $filename = 'invoice_' . $invoice->invoice_number . '.pdf';

            // Save to storage
            $path = 'company-invoices/' . $filename;
            Storage::put($path, $pdf->output());

            // Update invoice with PDF path
            $invoice->update(['pdf_path' => $path]);

            Log::info('Invoice PDF generated', [
                'invoice_id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'filename' => $filename
            ]);

            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to generate invoice PDF', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Get invoice PDF download URL
     */
    public function getInvoicePdfUrl(CompanyInvoice $invoice): string
    {
        if (!$invoice->pdf_path || !Storage::exists($invoice->pdf_path)) {
            // Regenerate PDF if it doesn't exist
            $this->generateInvoicePdf($invoice);
        }

        return Storage::url($invoice->pdf_path);
    }

    /**
     * Mark invoice as sent
     */
    public function markAsSent($id): bool
    {
        $invoice = $this->findById($id);
        if ($invoice) {
            $invoice->markAsSent();
            return true;
        }
        return false;
    }

    /**
     * Mark invoice as paid
     */
    public function markAsPaid($id): bool
    {
        $invoice = $this->findById($id);
        if ($invoice) {
            $invoice->markAsPaid();
            return true;
        }
        return false;
    }

    /**
     * Get invoice statistics for a company
     */
    public function getInvoiceStats(int $companyId): array
    {
        $invoices = CompanyInvoice::byCompany($companyId)->get();

        return [
            'total_invoices' => $invoices->count(),
            'total_amount' => $invoices->sum('total_amount'),
            'paid_amount' => $invoices->where('status', 'paid')->sum('total_amount'),
            'pending_amount' => $invoices->whereIn('status', ['draft', 'sent'])->sum('total_amount'),
            'overdue_count' => $invoices->filter(fn($inv) => $inv->isOverdue())->count(),
            'salary_invoices' => $invoices->where('invoice_type', 'salary')->count(),
            'custom_invoices' => $invoices->where('invoice_type', 'custom')->count(),
        ];
    }
}
