<?php

namespace App\Services;

use App\Services\Contracts\PfEsiFilingServiceInterface;
use App\Repositories\Contracts\PfEsiFilingRepositoryInterface;
use App\Models\PfEsiFiling;
use App\Models\SalaryRecord;
use App\Models\Labour;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PfEsiFilingService implements PfEsiFilingServiceInterface
{
    protected $PfEsiFilingRepository;

    // PF/ESI Rates and Limits (Indian Standards)
    const PF_RATES = [
        'employee_contribution' => 12, // 12% of basic salary
        'employer_contribution' => 12, // 12% of basic salary
        'administrative_charges' => 0.5, // 0.5% of basic salary
        'edli_charges' => 0.5, // 0.5% of basic salary
    ];

    const ESI_RATES = [
        'employee_contribution' => 0.75, // 0.75% of gross salary
        'employer_contribution' => 3.25, // 3.25% of gross salary
    ];

    const SALARY_LIMITS = [
        'pf_wage_ceiling' => 15000, // PF applicable up to ₹15,000 basic salary
        'esi_wage_ceiling' => 21000, // ESI applicable up to ₹21,000 gross salary
        'minimum_wages' => [
            'skilled' => 10000,    // Minimum wage for skilled labour
            'semi_skilled' => 9000, // Minimum wage for semi-skilled
            'unskilled' => 8000,   // Minimum wage for unskilled
        ]
    ];

    public function __construct(PfEsiFilingRepositoryInterface $PfEsiFilingRepository)
    {
        $this->PfEsiFilingRepository = $PfEsiFilingRepository;
    }

    public function getAll(): Collection
    {
        return $this->PfEsiFilingRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->PfEsiFilingRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->PfEsiFilingRepository->find($id);
    }

    public function create(array $data)
    {
        // Generate filing data if not provided
        if (!isset($data['filing_data']) || empty($data['filing_data'])) {
            $data['filing_data'] = $this->generateFilingData($data);
        }

        // Calculate PF/ESI amounts if not provided
        if (!isset($data['total_contribution']) || $data['total_contribution'] == 0) {
            $calculations = $this->calculatePfEsiAmounts($data);
            $data = array_merge($data, $calculations);
        }

        $pfEsiFiling = $this->PfEsiFilingRepository->create($data);

        // Generate CSV file for PF/ESI portal
        try {
            $this->generatePfEsiCsvFile($pfEsiFiling);
        } catch (\Exception $e) {
            Log::error('Failed to generate PF/ESI CSV', [
                'pf_esi_filing_id' => $pfEsiFiling->id,
                'error' => $e->getMessage()
            ]);
        }

        // Create PF/ESI filing invoice
        try {
            $this->createPfEsiFilingInvoice($pfEsiFiling);
        } catch (\Exception $e) {
            Log::error('Failed to create PF/ESI filing invoice', [
                'pf_esi_filing_id' => $pfEsiFiling->id,
                'error' => $e->getMessage()
            ]);
        }

        return $pfEsiFiling;
    }

    public function update($id, array $data)
    {
        $pfEsiFiling = $this->PfEsiFilingRepository->update($id, $data);

        // Regenerate CSV if filing data changed
        if ($pfEsiFiling && isset($data['filing_data'])) {
            try {
                $this->generatePfEsiCsvFile($pfEsiFiling);
            } catch (\Exception $e) {
                Log::error('Failed to regenerate PF/ESI CSV', [
                    'pf_esi_filing_id' => $pfEsiFiling->id,
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $pfEsiFiling;
    }

    public function delete($id): bool
    {
        $pfEsiFiling = $this->findById($id);
        if ($pfEsiFiling && $pfEsiFiling->excel_file_path) {
            Storage::delete($pfEsiFiling->excel_file_path);
        }

        return $this->PfEsiFilingRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        $query = $this->PfEsiFilingRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->get();
    }

    /**
     * Generate PF/ESI filing data based on type and period
     */
    private function generateFilingData(array $data): array
    {
        $companyId = $data['company_id'];
        $complianceType = $data['compliance_type'];
        $periodStart = Carbon::parse($data['period_start']);
        $periodEnd = Carbon::parse($data['period_end']);

        $filingData = [];

        if ($complianceType === 'pf') {
            $filingData = $this->generatePfFilingData($companyId, $periodStart, $periodEnd);
        } elseif ($complianceType === 'esi') {
            $filingData = $this->generateEsiFilingData($companyId, $periodStart, $periodEnd);
        }

        return $filingData;
    }

    /**
     * Generate PF filing data
     */
    private function generatePfFilingData(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        // Get salary records for the period
        $salaryRecords = SalaryRecord::byCompany($companyId)
            ->whereBetween('salary_month', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->where('status', 'paid')
            ->with('labour')
            ->get();

        $pfData = [];
        $totalEmployees = 0;
        $totalBasicWages = 0;
        $totalEmployeeContribution = 0;
        $totalEmployerContribution = 0;

        foreach ($salaryRecords as $salary) {
            // PF is calculated on basic salary, subject to wage ceiling
            $basicSalary = min($salary->basic_salary, self::SALARY_LIMITS['pf_wage_ceiling']);

            if ($basicSalary > 0) {
                $employeeContribution = $basicSalary * (self::PF_RATES['employee_contribution'] / 100);
                $employerContribution = $basicSalary * (self::PF_RATES['employer_contribution'] / 100);
                $adminCharges = $basicSalary * (self::PF_RATES['administrative_charges'] / 100);
                $edliCharges = $basicSalary * (self::PF_RATES['edli_charges'] / 100);

                $pfData[] = [
                    'uan' => $salary->labour->uan_number ?? '',
                    'member_id' => $salary->labour->pf_member_id ?? '',
                    'name' => $salary->labour->full_name,
                    'basic_wages' => number_format($basicSalary, 2),
                    'employee_contribution' => number_format($employeeContribution, 2),
                    'employer_contribution' => number_format($employerContribution, 2),
                    'admin_charges' => number_format($adminCharges, 2),
                    'edli_charges' => number_format($edliCharges, 2),
                    'total_contribution' => number_format($employeeContribution + $employerContribution + $adminCharges + $edliCharges, 2),
                ];

                $totalEmployees++;
                $totalBasicWages += $basicSalary;
                $totalEmployeeContribution += $employeeContribution;
                $totalEmployerContribution += $employerContribution;
            }
        }

        return [
            'compliance_type' => 'pf',
            'employee_details' => $pfData,
            'summary' => [
                'total_employees' => $totalEmployees,
                'total_basic_wages' => number_format($totalBasicWages, 2),
                'total_employee_contribution' => number_format($totalEmployeeContribution, 2),
                'total_employer_contribution' => number_format($totalEmployerContribution, 2),
                'total_admin_charges' => number_format($totalBasicWages * (self::PF_RATES['administrative_charges'] / 100), 2),
                'total_edli_charges' => number_format($totalBasicWages * (self::PF_RATES['edli_charges'] / 100), 2),
                'grand_total' => number_format(
                    $totalEmployeeContribution + $totalEmployerContribution +
                        ($totalBasicWages * (self::PF_RATES['administrative_charges'] / 100)) +
                        ($totalBasicWages * (self::PF_RATES['edli_charges'] / 100)),
                    2
                ),
            ]
        ];
    }

    /**
     * Generate ESI filing data
     */
    private function generateEsiFilingData(int $companyId, Carbon $startDate, Carbon $endDate): array
    {
        // Get salary records for the period
        $salaryRecords = SalaryRecord::byCompany($companyId)
            ->whereBetween('salary_month', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->where('status', 'paid')
            ->with('labour')
            ->get();

        $esiData = [];
        $totalEmployees = 0;
        $maleEmployees = 0;
        $femaleEmployees = 0;
        $totalGrossWages = 0;
        $totalEmployeeContribution = 0;
        $totalEmployerContribution = 0;

        foreach ($salaryRecords as $salary) {
            // ESI is calculated on gross salary, subject to wage ceiling
            $grossSalary = min($salary->gross_salary, self::SALARY_LIMITS['esi_wage_ceiling']);

            if ($grossSalary > 0) {
                $employeeContribution = $grossSalary * (self::ESI_RATES['employee_contribution'] / 100);
                $employerContribution = $grossSalary * (self::ESI_RATES['employer_contribution'] / 100);

                // Count gender
                if ($salary->labour->gender === 'male') {
                    $maleEmployees++;
                } else {
                    $femaleEmployees++;
                }

                $esiData[] = [
                    'insurance_number' => $salary->labour->esi_number ?? '',
                    'name' => $salary->labour->full_name,
                    'gross_wages' => number_format($grossSalary, 2),
                    'employee_contribution' => number_format($employeeContribution, 2),
                    'employer_contribution' => number_format($employerContribution, 2),
                    'total_contribution' => number_format($employeeContribution + $employerContribution, 2),
                    'days_worked' => $salary->present_days ?? 0,
                    'gender' => $salary->labour->gender,
                ];

                $totalEmployees++;
                $totalGrossWages += $grossSalary;
                $totalEmployeeContribution += $employeeContribution;
                $totalEmployerContribution += $employerContribution;
            }
        }

        return [
            'compliance_type' => 'esi',
            'employee_details' => $esiData,
            'summary' => [
                'total_employees' => $totalEmployees,
                'male_employees' => $maleEmployees,
                'female_employees' => $femaleEmployees,
                'total_gross_wages' => number_format($totalGrossWages, 2),
                'total_employee_contribution' => number_format($totalEmployeeContribution, 2),
                'total_employer_contribution' => number_format($totalEmployerContribution, 2),
                'grand_total' => number_format($totalEmployeeContribution + $totalEmployerContribution, 2),
            ]
        ];
    }

    /**
     * Calculate PF/ESI amounts
     */
    private function calculatePfEsiAmounts(array $data): array
    {
        $complianceType = $data['compliance_type'] ?? 'pf';
        $filingData = $data['filing_data'] ?? [];

        if ($complianceType === 'pf') {
            return $this->calculatePfAmounts($filingData);
        } elseif ($complianceType === 'esi') {
            return $this->calculateEsiAmounts($filingData);
        }

        return [];
    }

    /**
     * Calculate PF amounts
     */
    private function calculatePfAmounts(array $filingData): array
    {
        $summary = $filingData['summary'] ?? [];

        $employerContribution = (float) str_replace(',', '', $summary['total_employer_contribution'] ?? '0');
        $adminCharges = (float) str_replace(',', '', $summary['total_admin_charges'] ?? '0');
        $edliCharges = (float) str_replace(',', '', $summary['total_edli_charges'] ?? '0');
        $totalContribution = (float) str_replace(',', '', $summary['grand_total'] ?? '0');

        return [
            'employer_contribution' => $employerContribution,
            'administrative_charges' => $adminCharges,
            'edli_charges' => $edliCharges,
            'total_contribution' => $totalContribution,
            'total_payable_amount' => $totalContribution + ($data['interest_amount'] ?? 0) + ($data['penalty_amount'] ?? 0),
        ];
    }

    /**
     * Calculate ESI amounts
     */
    private function calculateEsiAmounts(array $filingData): array
    {
        $summary = $filingData['summary'] ?? [];

        $employerContribution = (float) str_replace(',', '', $summary['total_employer_contribution'] ?? '0');
        $totalContribution = (float) str_replace(',', '', $summary['grand_total'] ?? '0');

        return [
            'employer_contribution' => $employerContribution,
            'total_contribution' => $totalContribution,
            'total_payable_amount' => $totalContribution + ($data['interest_amount'] ?? 0) + ($data['penalty_amount'] ?? 0),
        ];
    }

    /**
     * Generate CSV file for PF/ESI portal upload
     */
    public function generatePfEsiCsvFile(PfEsiFiling $pfEsiFiling): string
    {
        try {
            $complianceType = $pfEsiFiling->compliance_type;
            $filingData = $pfEsiFiling->filing_data ?? [];

            $csvContent = '';

            if ($complianceType === 'pf') {
                $csvContent = $this->generatePfCsv($pfEsiFiling, $filingData);
            } elseif ($complianceType === 'esi') {
                $csvContent = $this->generateEsiCsv($pfEsiFiling, $filingData);
            }

            // Save CSV file
            $filename = 'pf_esi_' . $complianceType . '_' . $pfEsiFiling->establishment_code . '_' . $pfEsiFiling->period_start->format('Ym') . '.csv';
            $path = 'pf-esi-filings/' . $filename;

            Storage::put($path, $csvContent);

            // Update PF/ESI filing record
            $pfEsiFiling->update([
                'excel_file_path' => $path,
                'excel_generated_at' => now(),
                'filing_status' => 'ready_for_filing'
            ]);

            Log::info('PF/ESI CSV file generated', [
                'pf_esi_filing_id' => $pfEsiFiling->id,
                'filename' => $filename,
                'compliance_type' => $complianceType
            ]);

            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to generate PF/ESI CSV file', [
                'pf_esi_filing_id' => $pfEsiFiling->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Generate PF CSV format
     */
    private function generatePfCsv(PfEsiFiling $pfEsiFiling, array $filingData): string
    {
        $csv = "UAN,Member ID,Name,Basic Wages,Employee Contribution,Employer Contribution,Admin Charges,EDLI Charges,Total Contribution\n";

        if (isset($filingData['employee_details'])) {
            foreach ($filingData['employee_details'] as $employee) {
                $csv .= sprintf(
                    "%s,%s,%s,%s,%s,%s,%s,%s,%s\n",
                    $employee['uan'],
                    $employee['member_id'],
                    $employee['name'],
                    $employee['basic_wages'],
                    $employee['employee_contribution'],
                    $employee['employer_contribution'],
                    $employee['admin_charges'],
                    $employee['edli_charges'],
                    $employee['total_contribution']
                );
            }
        }

        return $csv;
    }

    /**
     * Generate ESI CSV format
     */
    private function generateEsiCsv(PfEsiFiling $pfEsiFiling, array $filingData): string
    {
        $csv = "Insurance Number,Name,Gross Wages,Employee Contribution,Employer Contribution,Total Contribution,Days Worked,Gender\n";

        if (isset($filingData['employee_details'])) {
            foreach ($filingData['employee_details'] as $employee) {
                $csv .= sprintf(
                    "%s,%s,%s,%s,%s,%s,%s,%s\n",
                    $employee['insurance_number'],
                    $employee['name'],
                    $employee['gross_wages'],
                    $employee['employee_contribution'],
                    $employee['employer_contribution'],
                    $employee['total_contribution'],
                    $employee['days_worked'],
                    $employee['gender']
                );
            }
        }

        return $csv;
    }

    /**
     * Create PF/ESI filing invoice
     */
    public function createPfEsiFilingInvoice(PfEsiFiling $pfEsiFiling)
    {
        try {
            $invoiceService = app(\App\Services\Contracts\CompanyInvoiceServiceInterface::class);

            $description = $pfEsiFiling->compliance_type === 'pf'
                ? "PF Filing Fee - {$pfEsiFiling->period_start->format('M Y')}"
                : "ESI Filing Fee - {$pfEsiFiling->period_start->format('M Y')}";

            $invoiceData = [
                'company_id' => $pfEsiFiling->company_id,
                'invoice_type' => 'custom',
                'invoice_date' => now()->toDateString(),
                'client_name' => $pfEsiFiling->compliance_type === 'pf' ? 'Employees Provident Fund Organization' : 'Employee State Insurance Corporation',
                'client_address' => 'Government of India',
                'client_gst' => 'Government Entity',
                'description' => $description,
                'items' => [
                    [
                        'description' => "{$pfEsiFiling->compliance_type} Filing Charges - {$pfEsiFiling->period_start->format('M Y')}",
                        'quantity' => 1,
                        'rate' => $pfEsiFiling->total_payable_amount,
                        'tax_rate' => 0
                    ]
                ],
                'reference_type' => 'pf_esi_filing',
                'reference_id' => $pfEsiFiling->id,
                'created_by' => $pfEsiFiling->generated_by,
            ];

            return $invoiceService->create($invoiceData);
        } catch (\Exception $e) {
            Log::error('Failed to create PF/ESI filing invoice', [
                'pf_esi_filing_id' => $pfEsiFiling->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * Generate PF/ESI filing for a specific period and type
     */
    public function generatePfEsiFiling(int $companyId, string $complianceType, string $yearMonth, int $userId): ?PfEsiFiling
    {
        $company = \App\Models\Company::find($companyId);
        if (!$company) {
            throw new \Exception('Company not found');
        }

        $periodStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $periodEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        // Check if filing already exists
        $existingFiling = PfEsiFiling::byCompany($companyId)
            ->byType($complianceType)
            ->where('period_start', $periodStart->format('Y-m-d'))
            ->first();

        if ($existingFiling) {
            throw new \Exception('PF/ESI filing already exists for this period and type');
        }

        $filingData = [
            'company_id' => $companyId,
            'compliance_type' => $complianceType,
            'establishment_code' => $complianceType === 'pf' ? ($company->pf_establishment_code ?? '') : ($company->esi_establishment_code ?? ''),
            'tan_number' => $company->tan_number ?? '',
            'period_start' => $periodStart->format('Y-m-d'),
            'period_end' => $periodEnd->format('Y-m-d'),
            'due_date' => $this->calculateDueDate($complianceType, $periodEnd),
            'generated_by' => $userId,
        ];

        return $this->create($filingData);
    }

    /**
     * Calculate due date for PF/ESI filing
     */
    private function calculateDueDate(string $complianceType, Carbon $periodEnd): string
    {
        if ($complianceType === 'pf') {
            // PF due date is 15th of following month
            return $periodEnd->copy()->addMonth()->setDay(15)->format('Y-m-d');
        } elseif ($complianceType === 'esi') {
            // ESI due date is 21st of following month
            return $periodEnd->copy()->addMonth()->setDay(21)->format('Y-m-d');
        }

        return $periodEnd->copy()->addMonth()->setDay(15)->format('Y-m-d');
    }

    /**
     * Get PF/ESI filing statistics for a company
     */
    public function getPfEsiStats(int $companyId): array
    {
        $filings = PfEsiFiling::byCompany($companyId)->get();

        return [
            'total_filings' => $filings->count(),
            'filed_filings' => $filings->where('filing_status', 'filed')->count(),
            'pending_filings' => $filings->where('filing_status', 'ready_for_filing')->count(),
            'overdue_filings' => $filings->filter(fn($f) => $f->isOverdue())->count(),
            'pf_filings' => $filings->where('compliance_type', 'pf')->count(),
            'esi_filings' => $filings->where('compliance_type', 'esi')->count(),
            'total_contributions' => $filings->where('filing_status', 'filed')->sum('total_payable_amount'),
            'current_year_filings' => $filings->where('period_start', '>=', now()->startOfYear()->format('Y-m-d'))->count(),
        ];
    }

    /**
     * Check minimum wage compliance
     */
    public function checkMinimumWageCompliance(int $companyId, string $yearMonth): array
    {
        $startDate = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $endDate = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        $labours = Labour::byEmployer($companyId)
            ->active()
            ->with(['attendances' => function ($query) use ($startDate, $endDate) {
                $query->whereBetween('attendance_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            }])
            ->get();

        $compliance = [
            'total_labours' => $labours->count(),
            'compliant_labours' => 0,
            'non_compliant_labours' => 0,
            'details' => []
        ];

        foreach ($labours as $labour) {
            $dailyWageRate = $labour->daily_wage_rate;
            $minimumWage = self::SALARY_LIMITS['minimum_wages'][$labour->skill_level ?? 'unskilled'] ?? self::SALARY_LIMITS['minimum_wages']['unskilled'];

            $isCompliant = $dailyWageRate >= $minimumWage;

            if ($isCompliant) {
                $compliance['compliant_labours']++;
            } else {
                $compliance['non_compliant_labours']++;
            }

            $compliance['details'][] = [
                'labour_id' => $labour->id,
                'name' => $labour->full_name,
                'skill_level' => $labour->skill_level ?? 'unskilled',
                'daily_wage_rate' => $dailyWageRate,
                'minimum_wage_required' => $minimumWage,
                'is_compliant' => $isCompliant,
                'variance' => $dailyWageRate - $minimumWage
            ];
        }

        return $compliance;
    }
}
