<?php

namespace App\Services;

use App\Services\Contracts\GstFilingServiceInterface;
use App\Repositories\Contracts\GstFilingRepositoryInterface;
use App\Models\GstFiling;
use App\Models\CompanyInvoice;
use App\Models\SalaryRecord;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class GstFilingService implements GstFilingServiceInterface
{
    protected $GstFilingRepository;

    // GST Rates for different services (Construction related)
    const GST_RATES = [
        'construction_services' => 18, // 18% for construction services
        'labour_services' => 18,       // 18% for labour services
        'consultation' => 18,          // 18% for consultation
        'maintenance' => 18,           // 18% for maintenance
    ];

    // SAC codes for services
    const SAC_CODES = [
        'construction_services' => '995412', // Construction services
        'labour_services' => '998511',       // Labour supply services
        'consultation' => '998311',          // Management consulting
        'maintenance' => '995419',           // Other construction services
    ];

    public function __construct(GstFilingRepositoryInterface $GstFilingRepository)
    {
        $this->GstFilingRepository = $GstFilingRepository;
    }

    public function getAll(): Collection
    {
        return $this->GstFilingRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->GstFilingRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->GstFilingRepository->find($id);
    }

    public function create(array $data)
    {
        // Generate filing data if not provided
        if (!isset($data['filing_data']) || empty($data['filing_data'])) {
            $data['filing_data'] = $this->generateFilingData($data);
        }

        // Calculate GST amounts if not provided
        if (!isset($data['total_tax_amount']) || $data['total_tax_amount'] == 0) {
            $calculations = $this->calculateGstAmounts($data);
            $data = array_merge($data, $calculations);
        }

        $gstFiling = $this->GstFilingRepository->create($data);

        // Generate CSV file for GST portal
        try {
            $this->generateGstCsvFile($gstFiling);
        } catch (\Exception $e) {
            Log::error('Failed to generate GST CSV', [
                'gst_filing_id' => $gstFiling->id,
                'error' => $e->getMessage()
            ]);
        }

        // Create GST filing invoice
        try {
            $this->createGstFilingInvoice($gstFiling);
        } catch (\Exception $e) {
            Log::error('Failed to create GST filing invoice', [
                'gst_filing_id' => $gstFiling->id,
                'error' => $e->getMessage()
            ]);
        }

        return $gstFiling;
    }

    public function update($id, array $data)
    {
        $gstFiling = $this->GstFilingRepository->update($id, $data);

        // Regenerate CSV if filing data changed
        if ($gstFiling && isset($data['filing_data'])) {
            try {
                $this->generateGstCsvFile($gstFiling);
            } catch (\Exception $e) {
                Log::error('Failed to regenerate GST CSV', [
                    'gst_filing_id' => $gstFiling->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $gstFiling;
    }

    public function delete($id): bool
    {
        $gstFiling = $this->findById($id);
        if ($gstFiling && $gstFiling->excel_file_path) {
            Storage::delete($gstFiling->excel_file_path);
        }

        return $this->GstFilingRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        $query = $this->GstFilingRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->get();
    }

    /**
     * Generate GST filing data based on return type and period
     */
    private function generateFilingData(array $data): array
    {
        $companyId = $data['company_id'];
        $gstReturnType = $data['gst_return_type'];
        $periodStart = Carbon::parse($data['period_start']);
        $periodEnd = Carbon::parse($data['period_end']);

        $filingData = [];

        switch ($gstReturnType) {
            case 'GSTR-1':
                $filingData = $this->generateGstr1Data($companyId, $periodStart, $periodEnd);
                break;
            case 'GSTR-3B':
                $filingData = $this->generateGstr3bData($companyId, $periodStart, $periodEnd);
                break;
            case 'GSTR-9':
                $filingData = $this->generateGstr9Data($companyId, $periodStart, $periodEnd);
                break;
            default:
                $filingData = $this->generateDefaultFilingData($companyId, $periodStart, $periodEnd);
        }

        return $filingData;
    }

    /**
     * Generate GSTR-1 data (Outward Supplies)
     */
    private function generateGstr1Data(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        // Get all invoices for the period
        $invoices = CompanyInvoice::byCompany($companyId)
            ->whereBetween('invoice_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->where('status', 'paid')
            ->get();

        $outwardSupplies = [];

        foreach ($invoices as $invoice) {
            $gstRate = $this->determineGstRate($invoice);
            $sacCode = $this->determineSacCode($invoice);

            // Calculate GST amounts (assuming intra-state for construction companies)
            $taxableAmount = $invoice->subtotal ?? $invoice->total_amount;
            $gstAmount = ($taxableAmount * $gstRate) / 100;
            $cgst = $gstAmount / 2;
            $sgst = $gstAmount / 2;

            $outwardSupplies[] = [
                'invoice_number' => $invoice->invoice_number,
                'invoice_date' => $invoice->invoice_date->format('d-m-Y'),
                'recipient_gstin' => $invoice->client_gst ?: 'URP', // Unregistered person
                'recipient_name' => $invoice->client_name,
                'sac_code' => $sacCode,
                'description' => $invoice->description ?: 'Construction Services',
                'taxable_amount' => number_format($taxableAmount, 2),
                'gst_rate' => $gstRate,
                'cgst_amount' => number_format($cgst, 2),
                'sgst_amount' => number_format($sgst, 2),
                'igst_amount' => '0.00',
                'cess_amount' => '0.00',
                'total_amount' => number_format($invoice->total_amount, 2),
            ];
        }

        return [
            'gstr_type' => 'GSTR-1',
            'outward_supplies' => $outwardSupplies,
            'summary' => [
                'total_invoices' => count($outwardSupplies),
                'total_taxable_amount' => array_sum(array_column($outwardSupplies, 'taxable_amount')),
                'total_cgst' => array_sum(array_column($outwardSupplies, 'cgst_amount')),
                'total_sgst' => array_sum(array_column($outwardSupplies, 'sgst_amount')),
                'total_igst' => array_sum(array_column($outwardSupplies, 'igst_amount')),
                'total_cess' => array_sum(array_column($outwardSupplies, 'cess_amount')),
            ]
        ];
    }

    /**
     * Generate GSTR-3B data (Monthly Summary)
     */
    private function generateGstr3bData(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        // Get outward supplies data
        $gstr1Data = $this->generateGstr1Data($companyId, $startDate, $endDate);

        $summary = $gstr1Data['summary'];

        return [
            'gstr_type' => 'GSTR-3B',
            'outward_supplies' => [
                'taxable_supplies' => [
                    'total_value' => $summary['total_taxable_amount'],
                    'igst' => $summary['total_igst'],
                    'cgst' => $summary['total_cgst'],
                    'sgst' => $summary['total_sgst'],
                    'cess' => $summary['total_cess'],
                ]
            ],
            'inward_supplies' => [
                'from_registered_suppliers' => [
                    'igst' => 0.00,
                    'cgst' => 0.00,
                    'sgst' => 0.00,
                    'cess' => 0.00,
                ],
                'from_unregistered_suppliers' => [
                    'igst' => 0.00,
                    'cgst' => 0.00,
                    'sgst' => 0.00,
                    'cess' => 0.00,
                ]
            ],
            'net_tax_liability' => [
                'igst' => $summary['total_igst'],
                'cgst' => $summary['total_cgst'],
                'sgst' => $summary['total_sgst'],
                'cess' => $summary['total_cess'],
                'total' => $summary['total_cgst'] + $summary['total_sgst'] + $summary['total_igst'] + $summary['total_cess']
            ]
        ];
    }

    /**
     * Generate GSTR-9 data (Annual Return)
     */
    private function generateGstr9Data(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        // For annual return, aggregate data for the entire year
        $yearStart = $startDate->copy()->startOfYear();
        $yearEnd = $startDate->copy()->endOfYear();

        $gstr3bData = $this->generateGstr3bData($companyId, $yearStart, $yearEnd);

        return [
            'gstr_type' => 'GSTR-9',
            'annual_summary' => $gstr3bData,
            'hsn_wise_summary' => $this->generateHsnWiseSummary($companyId, $yearStart, $yearEnd),
        ];
    }

    /**
     * Generate default filing data
     */
    private function generateDefaultFilingData(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        return [
            'gstr_type' => 'DEFAULT',
            'period' => $startDate->format('M Y'),
            'generated_at' => now()->toISOString(),
            'status' => 'generated'
        ];
    }

    /**
     * Calculate GST amounts
     */
    private function calculateGstAmounts(array $data): array
    {
        $gstReturnType = $data['gst_return_type'] ?? 'GSTR-3B';
        $filingData = $data['filing_data'] ?? [];

        $cgstAmount = 0;
        $sgstAmount = 0;
        $igstAmount = 0;
        $cessAmount = 0;

        if (isset($filingData['net_tax_liability'])) {
            $cgstAmount = $filingData['net_tax_liability']['cgst'] ?? 0;
            $sgstAmount = $filingData['net_tax_liability']['sgst'] ?? 0;
            $igstAmount = $filingData['net_tax_liability']['igst'] ?? 0;
            $cessAmount = $filingData['net_tax_liability']['cess'] ?? 0;
        }

        $totalTaxAmount = $cgstAmount + $sgstAmount + $igstAmount + $cessAmount;
        $totalPayableAmount = $totalTaxAmount + ($data['interest_amount'] ?? 0) + ($data['penalty_amount'] ?? 0);

        return [
            'cgst_amount' => $cgstAmount,
            'sgst_amount' => $sgstAmount,
            'igst_amount' => $igstAmount,
            'cess_amount' => $cessAmount,
            'total_tax_amount' => $totalTaxAmount,
            'total_payable_amount' => $totalPayableAmount,
        ];
    }

    /**
     * Generate CSV file for GST portal upload
     */
    public function generateGstCsvFile(GstFiling $gstFiling): string
    {
        try {
            $gstReturnType = $gstFiling->gst_return_type;
            $filingData = $gstFiling->filing_data ?? [];

            $csvContent = '';

            switch ($gstReturnType) {
                case 'GSTR-1':
                    $csvContent = $this->generateGstr1Csv($gstFiling, $filingData);
                    break;
                case 'GSTR-3B':
                    $csvContent = $this->generateGstr3bCsv($gstFiling, $filingData);
                    break;
                default:
                    $csvContent = $this->generateDefaultCsv($gstFiling, $filingData);
            }

            // Save CSV file
            $filename = 'gst_' . $gstReturnType . '_' . $gstFiling->gst_number . '_' . $gstFiling->period_start->format('Ym') . '.csv';
            $path = 'gst-filings/' . $filename;

            Storage::put($path, $csvContent);

            // Update GST filing record
            $gstFiling->update([
                'excel_file_path' => $path,
                'excel_generated_at' => now(),
                'filing_status' => 'ready_for_filing'
            ]);

            Log::info('GST CSV file generated', [
                'gst_filing_id' => $gstFiling->id,
                'filename' => $filename,
                'return_type' => $gstReturnType
            ]);

            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to generate GST CSV file', [
                'gst_filing_id' => $gstFiling->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generate GSTR-1 CSV format
     */
    private function generateGstr1Csv(GstFiling $gstFiling, array $filingData): string
    {
        $csv = "GSTIN of Supplier,Legal Name of Supplier,Invoice Number,Invoice Date,GSTIN of Recipient,Legal Name of Recipient,Place of Supply,SAC Code,Description of Services,HSN Code,Description of Goods,Taxable Value,IGST Amount,CGST Amount,SGST Amount,Cess Amount\n";

        if (isset($filingData['outward_supplies'])) {
            foreach ($filingData['outward_supplies'] as $supply) {
                $csv .= sprintf(
                    "%s,%s,%s,%s,%s,%s,%s,%s,%s,,,%s,%s,%s,%s,%s\n",
                    $gstFiling->gst_number,
                    $gstFiling->company->name,
                    $supply['invoice_number'],
                    $supply['invoice_date'],
                    $supply['recipient_gstin'],
                    $supply['recipient_name'],
                    '19', // Maharashtra state code (assuming)
                    $supply['sac_code'],
                    $supply['description'],
                    $supply['taxable_amount'],
                    $supply['igst_amount'],
                    $supply['cgst_amount'],
                    $supply['sgst_amount'],
                    $supply['cess_amount']
                );
            }
        }

        return $csv;
    }

    /**
     * Generate GSTR-3B CSV format
     */
    private function generateGstr3bCsv(GstFiling $gstFiling, array $filingData): string
    {
        $csv = "GSTIN,Legal Name,Period,Taxable Value,IGST,CGST,SGST,Cess,Total Tax\n";

        if (isset($filingData['net_tax_liability'])) {
            $liability = $filingData['net_tax_liability'];
            $csv .= sprintf(
                "%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                $gstFiling->gst_number,
                $gstFiling->company->name,
                $gstFiling->period_start->format('mY'),
                $liability['taxable_value'] ?? 0,
                $liability['igst'],
                $liability['cgst'],
                $liability['sgst'],
                $liability['cess'],
                $liability['total']
            );
        }

        return $csv;
    }

    /**
     * Generate default CSV format
     */
    private function generateDefaultCsv(GstFiling $gstFiling, array $filingData): string
    {
        $csv = "GSTIN,Legal Name,Return Type,Period,Tax Amount,Status\n";
        $csv .= sprintf(
            "%s,%s,%s,%s,%s,%s\n",
            $gstFiling->gst_number,
            $gstFiling->company->name,
            $gstFiling->gst_return_type,
            $gstFiling->period_start->format('M Y'),
            $gstFiling->total_tax_amount,
            $gstFiling->filing_status
        );

        return $csv;
    }

    /**
     * Create GST filing invoice
     */
    public function createGstFilingInvoice(GstFiling $gstFiling): ?CompanyInvoice
    {
        try {
            $invoiceService = app(\App\Services\Contracts\CompanyInvoiceServiceInterface::class);

            $invoiceData = [
                'company_id' => $gstFiling->company_id,
                'invoice_type' => 'custom',
                'invoice_date' => now()->toDateString(),
                'client_name' => 'Government of India - GST Department',
                'client_address' => 'GST Council, New Delhi, India',
                'client_gst' => 'GST Department',
                'description' => "GST Filing Fee - {$gstFiling->gst_return_type} for {$gstFiling->period_start->format('M Y')}",
                'items' => [
                    [
                        'description' => "GST Filing Charges - {$gstFiling->gst_return_type}",
                        'quantity' => 1,
                        'rate' => $gstFiling->total_payable_amount,
                        'tax_rate' => 0
                    ]
                ],
                'reference_type' => 'gst_filing',
                'reference_id' => $gstFiling->id,
                'created_by' => $gstFiling->generated_by,
            ];

            return $invoiceService->create($invoiceData);
        } catch (\Exception $e) {
            Log::error('Failed to create GST filing invoice', [
                'gst_filing_id' => $gstFiling->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Determine GST rate for invoice
     */
    private function determineGstRate(CompanyInvoice $invoice): int
    {
        // For construction companies, most services are at 18%
        // This can be enhanced based on specific service types
        return self::GST_RATES['construction_services'];
    }

    /**
     * Determine SAC code for invoice
     */
    private function determineSacCode(CompanyInvoice $invoice): string
    {
        // Default to construction services SAC code
        return self::SAC_CODES['construction_services'];
    }

    /**
     * Generate HSN-wise summary for GSTR-9
     */
    private function generateHsnWiseSummary(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        $invoices = CompanyInvoice::byCompany($companyId)
            ->whereBetween('invoice_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->where('status', 'paid')
            ->get();

        $hsnSummary = [];

        foreach ($invoices as $invoice) {
            $sacCode = $this->determineSacCode($invoice);
            $gstRate = $this->determineGstRate($invoice);
            $taxableAmount = $invoice->subtotal ?? $invoice->total_amount;
            $gstAmount = ($taxableAmount * $gstRate) / 100;

            if (!isset($hsnSummary[$sacCode])) {
                $hsnSummary[$sacCode] = [
                    'hsn_code' => $sacCode,
                    'description' => 'Construction Services',
                    'uqc' => 'NOS', // Number
                    'total_quantity' => 0,
                    'total_value' => 0,
                    'taxable_value' => 0,
                    'igst' => 0,
                    'cgst' => 0,
                    'sgst' => 0,
                    'cess' => 0,
                ];
            }

            $hsnSummary[$sacCode]['total_quantity'] += 1;
            $hsnSummary[$sacCode]['total_value'] += $invoice->total_amount;
            $hsnSummary[$sacCode]['taxable_value'] += $taxableAmount;
            $hsnSummary[$sacCode]['cgst'] += $gstAmount / 2;
            $hsnSummary[$sacCode]['sgst'] += $gstAmount / 2;
        }

        return array_values($hsnSummary);
    }

    /**
     * Get GST filing statistics for a company
     */
    public function getGstStats(int $companyId): array
    {
        $filings = GstFiling::byCompany($companyId)->get();

        $currentYear = now()->year;
        $yearFilings = $filings->where('period_start', '>=', "{$currentYear}-01-01")
            ->where('period_start', '<=', "{$currentYear}-12-31");

        return [
            'total_filings' => $filings->count(),
            'filed_filings' => $filings->where('filing_status', 'filed')->count(),
            'pending_filings' => $filings->where('filing_status', 'ready_for_filing')->count(),
            'overdue_filings' => $filings->filter(fn($f) => $f->isOverdue())->count(),
            'current_year_filings' => $yearFilings->count(),
            'total_tax_paid' => $filings->where('filing_status', 'filed')->sum('total_payable_amount'),
            'gstr1_filings' => $filings->where('gst_return_type', 'GSTR-1')->count(),
            'gstr3b_filings' => $filings->where('gst_return_type', 'GSTR-3B')->count(),
            'gstr9_filings' => $filings->where('gst_return_type', 'GSTR-9')->count(),
        ];
    }

    /**
     * Generate GST filing for a specific period and return type
     */
    public function generateGstFiling(int $companyId, string $gstReturnType, string $yearMonth, int $userId): ?GstFiling
    {
        $company = \App\Models\Company::find($companyId);
        if (!$company || !$company->gst_number) {
            throw new \Exception('Company GST number not found');
        }

        $periodStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $periodEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        // Check if filing already exists
        $existingFiling = GstFiling::byCompany($companyId)
            ->where('gst_return_type', $gstReturnType)
            ->where('period_start', $periodStart->format('Y-m-d'))
            ->first();

        if ($existingFiling) {
            throw new \Exception('GST filing already exists for this period and return type');
        }

        $filingData = [
            'company_id' => $companyId,
            'gst_number' => $company->gst_number,
            'gst_return_type' => $gstReturnType,
            'hsn_sac_code' => self::SAC_CODES['construction_services'],
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => $periodEnd->format('Y-m-d'),
            'due_date' => $this->calculateDueDate($gstReturnType, $periodEnd),
            'generated_by' => $userId,
        ];

        return $this->create($filingData);
    }

    /**
     * Calculate due date for GST filing based on return type
     */
    private function calculateDueDate(string $gstReturnType, Carbon $periodEnd): string
    {
        switch ($gstReturnType) {
            case 'GSTR-1':
                // 11th of next month
                return $periodEnd->copy()->addMonth()->setDay(11)->format('Y-m-d');
            case 'GSTR-3B':
                // 20th of next month
                return $periodEnd->copy()->addMonth()->setDay(20)->format('Y-m-d');
            case 'GSTR-9':
                // 31st December of next financial year
                $nextYear = $periodEnd->year + 1;
                return Carbon::createFromDate($nextYear, 12, 31)->format('Y-m-d');
            default:
                return $periodEnd->copy()->addMonth()->setDay(20)->format('Y-m-d');
        }
    }
}
