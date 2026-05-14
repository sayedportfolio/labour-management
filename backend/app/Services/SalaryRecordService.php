<?php

namespace App\Services;

use App\Services\Contracts\SalaryRecordServiceInterface;
use App\Repositories\Contracts\SalaryRecordRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\Labour;
use App\Models\Attendance;
use App\Models\LabourAdvance;
use App\Models\LabourOvertime;
use App\Models\SalaryRecord;
use App\Models\SalaryAllowance;
use App\Models\SalaryDeduction;
use App\Models\LabourAdvanceBalance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\SalarySlipService;
use Exception;

class SalaryRecordService implements SalaryRecordServiceInterface
{
    protected $SalaryRecordRepository;

    public function __construct(SalaryRecordRepositoryInterface $SalaryRecordRepository)
    {
        $this->SalaryRecordRepository = $SalaryRecordRepository;
    }

    public function getAll(): Collection
    {
        return $this->SalaryRecordRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        try {
            // Use repository's with method for eager loading
            $query = $this->SalaryRecordRepository->with([
                'labour:id,first_name,last_name',
                'company:id,name'
            ]);

            foreach ($conditions as $field => $value) {
                if ($field === 'month' && !empty($value)) {
                    // Handle month filtering - convert YYYY-MM to date range
                    $query = $query->where('salary_month', '>=', $value . '-01')
                        ->where('salary_month', '<', date('Y-m-01', strtotime($value . '-01 +1 month')));
                } elseif ($field === 'labour_id' && empty($value)) {
                    // Skip empty labour_id filter
                    continue;
                } else {
                    $query = $query->where($field, $value);
                }
            }

            return $query->paginate($perPage);
        } catch (\Exception $e) {
            // If relationship loading fails, fall back to basic query
            Log::warning('Failed to load relationships in salary records', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->SalaryRecordRepository->getPaginated($perPage, $conditions);
        }
    }

    public function findById($id)
    {
        return $this->SalaryRecordRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->SalaryRecordRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->SalaryRecordRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->SalaryRecordRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->SalaryRecordRepository->findWhere($conditions);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->SalaryRecordRepository->findOneWhere($conditions);
    }

    public function byCompany(int $companyId)
    {
        return $this->SalaryRecordRepository->byCompany($companyId);
    }

    public function byLabour(int $labourId)
    {
        return $this->SalaryRecordRepository->byLabour($labourId);
    }

    public function byMonth(string $yearMonth)
    {
        return $this->SalaryRecordRepository->byMonth($yearMonth);
    }

    public function approved()
    {
        return $this->SalaryRecordRepository->approved();
    }

    public function pending()
    {
        return $this->SalaryRecordRepository->pending();
    }

    public function currentMonth()
    {
        return $this->SalaryRecordRepository->currentMonth();
    }

    /**
     * Process bulk salary for all active labours in a company for a specific month
     */
    public function processBulkSalary(int $companyId, string $yearMonth, int $userId): array
    {
        try {
            DB::beginTransaction();

            $results = [];
            $successCount = 0;
            $errorCount = 0;

            // Get all active labours for the company
            $labours = Labour::active()
                ->byEmployer($companyId)
                ->get();

            foreach ($labours as $labour) {
                try {
                    // Check if labour has any attendance records for this month
                    $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
                    $monthEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

                    $hasAttendance = Attendance::byLabour($labour->id)
                        ->byDateRange($monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'))
                        ->exists();

                    if (!$hasAttendance) {
                        // Skip labour if no attendance records for this month
                        $results[] = [
                            'labour_id' => $labour->id,
                            'labour_name' => $labour->full_name,
                            'status' => 'skipped',
                            'reason' => 'No attendance records for this month'
                        ];
                        continue;
                    }

                    $salaryData = $this->calculateSalaryForLabour($labour, $yearMonth, $companyId);

                    if ($salaryData && $salaryData['basic_salary'] > 0) {
                        $salaryData['approved_by'] = $userId;
                        $salaryData['status'] = 'approved'; // Auto-approve for bulk processing

                        $salaryRecord = $this->create($salaryData);

                        // Process only advance-recovery deductions in advance ledger
                        $this->processAdvanceDeductions($labour->id, $yearMonth, $salaryData['advance_deductions']);

                        // Mock payment processing
                        $this->processMockPayment($salaryRecord);

                        $results[] = [
                            'labour_id' => $labour->id,
                            'labour_name' => $labour->full_name,
                            'salary_id' => $salaryRecord->id,
                            'net_salary' => $salaryRecord->net_salary,
                            'status' => 'success'
                        ];

                        $successCount++;
                    } else {
                        $results[] = [
                            'labour_id' => $labour->id,
                            'labour_name' => $labour->full_name,
                            'status' => 'skipped',
                            'reason' => 'No payable salary (basic salary is zero)'
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to process salary for labour ' . $labour->id, [
                        'error' => $e->getMessage(),
                        'labour_id' => $labour->id,
                        'year_month' => $yearMonth
                    ]);

                    $results[] = [
                        'labour_id' => $labour->id,
                        'labour_name' => $labour->full_name,
                        'status' => 'error',
                        'error' => $e->getMessage()
                    ];

                    $errorCount++;
                }
            }

            // Create automatic salary invoice after successful processing
            if ($successCount > 0) {
                try {
                    $invoice = app(\App\Services\Contracts\CompanyInvoiceServiceInterface::class)
                        ->createSalaryInvoice($companyId, $yearMonth, $userId);

                    if ($invoice) {
                        Log::info('Automatic salary invoice created', [
                            'company_id' => $companyId,
                            'year_month' => $yearMonth,
                            'invoice_id' => $invoice->id,
                            'invoice_number' => $invoice->invoice_number,
                            'total_amount' => $invoice->total_amount
                        ]);
                    }
                } catch (\Exception $e) {
                    Log::error('Failed to create automatic salary invoice', [
                        'company_id' => $companyId,
                        'year_month' => $yearMonth,
                        'error' => $e->getMessage()
                    ]);
                }
            }

            DB::commit();

            return [
                'total_processed' => $labours->count(),
                'success_count' => $successCount,
                'error_count' => $errorCount,
                'results' => $results,
                'invoice_created' => isset($invoice) ? $invoice->invoice_number : null
            ];
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Bulk salary processing failed', [
                'company_id' => $companyId,
                'year_month' => $yearMonth,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Process salary for a specific labour
     */
    public function processIndividualSalary(int $labourId, string $yearMonth, int $companyId, int $userId): SalaryRecord
    {
        try {
            DB::beginTransaction();

            $labour = Labour::findOrFail($labourId);

            // Verify labour belongs to company
            if ($labour->current_employer_id !== $companyId) {
                throw new \Exception('Labour does not belong to this company');
            }

            // Check if labour has any attendance records for this month
            $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
            $monthEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

            $hasAttendance = Attendance::byLabour($labour->id)
                ->byDateRange($monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'))
                ->exists();

            if (!$hasAttendance) {
                throw new \Exception('No attendance records found for this labour in the selected month');
            }

            $salaryData = $this->calculateSalaryForLabour($labour, $yearMonth, $companyId);

            if (!$salaryData || $salaryData['basic_salary'] <= 0) {
                throw new \Exception('Unable to calculate salary for this labour (basic salary is zero)');
            }

            $salaryData['approved_by'] = $userId;
            $salaryData['status'] = 'approved';

            $salaryRecord = $this->create($salaryData);

            // Process only advance-recovery deductions in advance ledger
            $this->processAdvanceDeductions($labour->id, $yearMonth, $salaryData['advance_deductions']);

            // Mock payment processing
            $this->processMockPayment($salaryRecord);

            DB::commit();

            return $salaryRecord;
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Individual salary processing failed', [
                'labour_id' => $labourId,
                'year_month' => $yearMonth,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    /**
     * Calculate salary components for a labour using dynamic allowances and deductions
     */
    private function calculateSalaryForLabour(Labour $labour, string $yearMonth, int $companyId): ?array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();
        $monthEnd = Carbon::createFromFormat('Y-m', $yearMonth)->endOfMonth();

        // Calculate working days in month
        $totalWorkingDays = $monthStart->diffInDays($monthEnd) + 1;

        // Get attendance for the month
        $attendances = Attendance::byLabour($labour->id)
            ->byDateRange($monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'))
            ->get();

        $presentDays = $attendances->where('status', 'present')->count() +
            $attendances->where('status', 'half_day')->count() * 0.5;

        $absentDays = $totalWorkingDays - $presentDays;

        // Calculate working hours from attendance
        $workingHours = $attendances->sum('working_hours');
        $attendanceOvertimeHours = $attendances->sum('overtime_hours');

        // Use approved overtime entries as payable overtime source
        $overtimes = LabourOvertime::byCompany($companyId)
            ->byLabour($labour->id)
            ->approved()
            ->byDateRange($monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d'))
            ->get();

        $overtimeHours = $overtimes->sum('overtime_hours');
        $overtimeAmount = $overtimes->sum('overtime_amount');

        // Fallback to attendance overtime hours if overtime entries are not maintained yet
        if ($overtimeHours <= 0 && $attendanceOvertimeHours > 0) {
            $overtimeHours = $attendanceOvertimeHours;
        }

        // Calculate basic salary based on daily wage rate and present days
        $basicSalary = $labour->daily_wage_rate * $presentDays;

        // Get active allowances for the company
        $allowances = SalaryAllowance::byCompany($companyId)->active()->get();

        // Calculate dynamic allowances
        $appliedAllowances = [];
        $totalAllowances = 0;

        foreach ($allowances as $allowance) {
            $amount = $allowance->calculateAmount($basicSalary);
            $appliedAllowances[] = [
                'allowance_id' => $allowance->id,
                'name' => $allowance->name,
                'code' => $allowance->code,
                'type' => $allowance->type,
                'amount' => $amount,
            ];
            $totalAllowances += $amount;
        }

        // Add overtime pay as an earnings component
        if ($overtimeAmount > 0) {
            $appliedAllowances[] = [
                'allowance_id' => 'overtime',
                'name' => 'Overtime Pay',
                'code' => 'OVERTIME',
                'type' => 'fixed',
                'amount' => $overtimeAmount,
            ];
            $totalAllowances += $overtimeAmount;
        }

        // Calculate gross salary (basic + allowances)
        $grossSalary = $basicSalary + $totalAllowances;

        // Get active deductions for the company
        $deductions = SalaryDeduction::byCompany($companyId)->active()->get();

        // Calculate dynamic deductions
        $appliedDeductions = [];
        $totalDeductions = 0;

        foreach ($deductions as $deduction) {
            $amount = $deduction->calculateAmount($basicSalary, $grossSalary);
            $appliedDeductions[] = [
                'deduction_id' => $deduction->id,
                'name' => $deduction->name,
                'code' => $deduction->code,
                'type' => $deduction->type,
                'statutory_type' => $deduction->statutory_type,
                'amount' => $amount,
            ];
            $totalDeductions += $amount;
        }

        // Calculate pending advance deductions (these are handled separately)
        $pendingAdvances = LabourAdvance::byLabour($labour->id)
            ->approved()
            ->where('remaining_balance', '>', 0)
            ->get();

        $advanceDeductions = 0;
        foreach ($pendingAdvances as $advance) {
            $deduction = min($advance->installment_amount, $advance->remaining_balance);
            $advanceDeductions += $deduction;
            $appliedDeductions[] = [
                'deduction_id' => 'advance_' . $advance->id,
                'name' => 'Advance Recovery',
                'code' => 'ADV_REC',
                'type' => 'fixed',
                'statutory_type' => null,
                'amount' => $deduction,
            ];
        }

        $totalDeductions += $advanceDeductions;
        $netSalary = $grossSalary - $totalDeductions;

        return [
            'company_id' => $companyId,
            'labour_id' => $labour->id,
            'salary_month' => $monthStart->format('Y-m-d'),
            'total_working_days' => $totalWorkingDays,
            'present_days' => $presentDays,
            'absent_days' => $absentDays,
            'working_hours' => $workingHours,
            'overtime_hours' => $overtimeHours,
            'basic_salary' => $basicSalary,
            'allowances' => $appliedAllowances,
            'deductions' => $appliedDeductions,
            'gross_salary' => $grossSalary,
            'total_deductions' => $totalDeductions,
            'net_salary' => $netSalary,
            'advance_deductions' => $advanceDeductions,
        ];
    }

    /**
     * Process advance deductions and update remaining balances
     */
    private function processAdvanceDeductions(int $labourId, string $yearMonth, float $advanceDeductions): void
    {
        $pendingAdvances = LabourAdvance::byLabour($labourId)
            ->approved()
            ->where('remaining_balance', '>', 0)
            ->orderBy('advance_date')
            ->get();

        $remainingDeduction = $advanceDeductions;
        $totalAdvanceDeducted = 0;
        $repaymentDetails = [];

        foreach ($pendingAdvances as $advance) {
            if ($remainingDeduction <= 0) break;

            $deductionAmount = min($advance->installment_amount, $advance->remaining_balance, $remainingDeduction);

            $advance->remaining_balance -= $deductionAmount;
            $advance->remaining_installments = max(0, $advance->remaining_installments - 1);

            if ($advance->remaining_balance <= 0) {
                $advance->status = 'completed';
            }

            $advance->save();

            $repaymentDetails[] = [
                'advance_id' => $advance->id,
                'advance_date' => $advance->advance_date,
                'original_amount' => $advance->advance_amount,
                'deducted_amount' => $deductionAmount,
                'remaining_balance' => $advance->remaining_balance,
            ];

            $totalAdvanceDeducted += $deductionAmount;
            $remainingDeduction -= $deductionAmount;
        }

        // Update or create advance balance record for this month
        $this->updateAdvanceBalanceRecord($labourId, $yearMonth, $totalAdvanceDeducted, $repaymentDetails);
    }

    /**
     * Update or create advance balance record for a labour and month
     */
    private function updateAdvanceBalanceRecord(int $labourId, string $yearMonth, float $advanceRepaid, array $repaymentDetails): void
    {
        // Get company ID from labour
        $labour = Labour::find($labourId);
        if (!$labour) return;

        $companyId = $labour->current_employer_id;

        // Calculate monthly balance
        $balanceData = LabourAdvanceBalance::calculateMonthlyBalance($companyId, $labourId, $yearMonth);

        // Update the repaid amount and details
        $balanceData['advance_repaid'] = $advanceRepaid;
        $balanceData['repayment_details'] = $repaymentDetails;

        // Recalculate closing balance
        $balanceData['closing_balance'] = $balanceData['opening_balance'] + $balanceData['advance_taken'] - $balanceData['advance_repaid'];

        // Update or create the balance record
        LabourAdvanceBalance::updateOrCreate(
            [
                'company_id' => $companyId,
                'labour_id' => $labourId,
                'balance_month' => $yearMonth . '-01',
            ],
            $balanceData
        );
    }

    /**
     * Mock payment processing
     */
    private function processMockPayment(SalaryRecord $salaryRecord): void
    {
        // This is a mock implementation
        // In real implementation, this would integrate with actual payment gateway
        Log::info('Mock payment processed', [
            'salary_record_id' => $salaryRecord->id,
            'amount' => $salaryRecord->net_salary,
            'labour_id' => $salaryRecord->labour_id,
            'status' => 'success'
        ]);

        // Update salary record status to paid
        $salaryRecord->update(['status' => 'paid']);
    }
}
