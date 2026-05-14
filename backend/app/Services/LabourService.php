<?php

namespace App\Services;

use App\Services\Contracts\LabourServiceInterface;
use App\Repositories\Contracts\LabourRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LabourService implements LabourServiceInterface
{
    protected $LabourRepository;

    public function __construct(LabourRepositoryInterface $LabourRepository)
    {
        $this->LabourRepository = $LabourRepository;
    }

    public function getAll(): Collection
    {
        return $this->LabourRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->LabourRepository->getPaginated($perPage, $conditions);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->LabourRepository->findOneWhere($conditions);
    }

    public function findWhere(array $conditions)
    {
        return $this->LabourRepository->findWhere($conditions);
    }

    public function search(string $searchTerm)
    {
        return $this->LabourRepository->search($searchTerm);
    }

    public function active()
    {
        return $this->LabourRepository->active();
    }

    public function byCompany(int $companyId)
    {
        return $this->LabourRepository->byCompany($companyId);
    }

    public function verified()
    {
        return $this->LabourRepository->verified();
    }

    public function whereHas(string $relation, callable $callback)
    {
        return $this->LabourRepository->whereHas($relation, $callback);
    }

    public function with(array $relations)
    {
        return $this->LabourRepository->with($relations);
    }

    public function findById($id)
    {
        return $this->LabourRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->LabourRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Handle email update - update both labour and user records
        if (isset($data['email'])) {
            $labour = $this->LabourRepository->find($id);
            if ($labour && $labour->user) {
                $labour->user->update(['email' => $data['email']]);
            }
        }

        // Add business logic here if needed
        return $this->LabourRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->LabourRepository->delete($id);
    }

    /**
     * Calculate current month salary projections for a labour
     */
    private function calculateCurrentMonthProjections($labour, int $companyId): ?array
    {
        $currentMonth = now()->format('Y-m');
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        // Get current month attendance
        $currentMonthAttendances = $labour->attendances()
            ->whereBetween('attendance_date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->get();

        // Calculate present days (present = 1, half_day = 0.5)
        $presentDays = 0;
        $presentDays += $currentMonthAttendances->where('status', 'present')->count();
        $presentDays += $currentMonthAttendances->where('status', 'half_day')->count() * 0.5;

        // Calculate basic salary for current month
        $basicSalary = (float) $labour->basic_salary;
        $dailyWageRate = $basicSalary / 30; // Monthly salary / 30 days
        $basicSalaryEarned = $presentDays * $dailyWageRate;

        // Debug logging for salary calculations
        error_log("Salary Debug - Labour ID: {$labour->id}, Basic Salary: {$basicSalary}, Daily Wage: {$dailyWageRate}, Days Worked: {$presentDays}, Basic Earned: {$basicSalaryEarned}");

        // Get overtime earnings from database (already calculated with proper rates and multipliers)
        $totalOvertimeHours = $currentMonthAttendances->sum('overtime_hours');
        $overtimeEarnings = $currentMonthAttendances->sum('overtime_amount');

        // Get current outstanding advance balance
        $currentOutstandingAdvances = \App\Models\LabourAdvanceBalance::getOutstandingBalance($labour->id, $currentMonth);

        // Calculate gross earnings
        $grossEarnings = $basicSalaryEarned + $overtimeEarnings;

        // Calculate deductions (PF, ESI)
        $pfDeduction = $basicSalaryEarned * 0.12; // 12% PF
        $esiDeduction = min($grossEarnings * 0.0075, 1500); // 0.75% ESI, max 1500

        // Total deductions including advances
        $totalDeductions = $pfDeduction + $esiDeduction + $currentOutstandingAdvances;

        // Net pending salary
        $netPendingSalary = $grossEarnings - $totalDeductions;

        return [
            'current_month' => $currentMonth,
            'days_worked' => $presentDays,
            'daily_wage_rate' => round($dailyWageRate, 2),
            'basic_salary_earned' => round($basicSalaryEarned, 2),
            'overtime_hours' => $totalOvertimeHours,
            'overtime_earnings' => round($overtimeEarnings, 2),
            'gross_earnings' => round($grossEarnings, 2),
            'pf_deduction' => round($pfDeduction, 2),
            'esi_deduction' => round($esiDeduction, 2),
            'advance_deductions' => round($currentOutstandingAdvances, 2),
            'total_deductions' => round($totalDeductions, 2),
            'net_pending_salary' => round($netPendingSalary, 2),
            'calculation_date' => now()->toISOString(),
        ];
    }

    /**
     * Get comprehensive labour profile with all related data
     */
    public function getLabourProfileWithAllData(int $labourId, int $companyId): array
    {
        $labour = $this->LabourRepository->find($labourId);

        if (!$labour || $labour->current_employer_id !== $companyId) {
            return [];
        }

        // Get related data
        $documents = $labour->documents()->get();
        $attendances = $labour->attendances()->orderBy('attendance_date', 'desc')->limit(50)->get();
        $salaries = $labour->salaryRecords()->orderBy('salary_month', 'desc')->limit(12)->get();
        $advances = $labour->advances()->orderBy('created_at', 'desc')->limit(20)->get();
        $overtimes = $labour->overtimes()->orderBy('overtime_date', 'desc')->limit(30)->get();
        $leaveRequests = $labour->leaveRequests()->orderBy('created_at', 'desc')->limit(20)->get();
        $advanceBalances = \App\Models\LabourAdvanceBalance::byLabour($labourId)
            ->byCompany($companyId)
            ->orderBy('balance_month', 'desc')
            ->limit(12)
            ->get();

        // Calculate current month projections - ensure it's always an array
        $currentMonthCalculations = $this->calculateCurrentMonthProjections($labour, $companyId);
        if (!is_array($currentMonthCalculations)) {
            $currentMonthCalculations = [];
        }

        // Calculate summary statistics
        $totalWorkingDays = $attendances->where('status', 'present')->count() +
            $attendances->where('status', 'half_day')->count() * 0.5;
        $totalOvertimeHours = $attendances->sum('overtime_hours');
        $lastSalary = $salaries->first();
        $pendingAdvances = $advances->where('status', 'approved')->where('paid', false)->sum('advance_amount');

        return [
            'basic_info' => [
                'id' => $labour->id,
                'employee_id' => $labour->employee_id,
                'full_name' => $labour->full_name,
                'first_name' => $labour->first_name,
                'last_name' => $labour->last_name,
                'email' => $labour->email,
                'phone' => $labour->phone,
                'date_of_birth' => date('Y-m-d', strtotime($labour->date_of_birth)),
                'gender' => $labour->gender,
                'address' => $labour->address,
                'city' => $labour->city,
                'state' => $labour->state,
                'pincode' => $labour->pincode,
                'emergency_contact_name' => $labour->emergency_contact_name,
                'emergency_contact_phone' => $labour->emergency_contact_phone,
                'daily_wage_rate' => (float) $labour->daily_wage_rate, // Include for hybrid calculation - ensure numeric
                'bank_account_number' => $labour->bank_account_number ? '****' . substr($labour->bank_account_number, -4) : null,
                'bank_name' => $labour->bank_name,
                'ifsc_code' => $labour->bank_ifsc_code,
                'aadhar_number' => $labour->aadhaar_number ? '****' . substr($labour->aadhaar_number, -4) : null,
                'pan_number' => $labour->pan_number,
                'skills' => $labour->skills,
                'experience' => $labour->experience,
                'profile_photo' => $labour->profile_photo,
                'is_active' => $labour->is_active,
                'status' => $labour->status,
                'current_employer_id' => $labour->current_employer_id,
                'created_at' => $labour->created_at,
                'updated_at' => $labour->updated_at,
            ],
            'company_info' => [
                'id' => $companyId,
                'name' => $labour->currentEmployer->name ?? 'Company Name',
                'address' => $labour->currentEmployer->address ?? 'Company Address',
                'phone' => $labour->currentEmployer->phone ?? 'N/A',
                'email' => $labour->currentEmployer->email ?? 'N/A',
                'gst_number' => $labour->currentEmployer->gst_number ?? null,
                'pan_number' => $labour->currentEmployer->pan_number ?? null,
            ],
            'documents' => $documents->map(function ($doc) {
                return [
                    'id' => $doc->id,
                    'document_type' => $doc->document_type,
                    'document_number' => $doc->document_number,
                    'issue_date' => $doc->issue_date,
                    'expiry_date' => $doc->expiry_date,
                    'file_path' => $doc->file_path,
                    'status' => $doc->status,
                    'created_at' => $doc->created_at,
                ];
            }),
            'attendances' => [
                'summary' => [
                    'total_records' => $attendances->count(),
                    'present_days' => $attendances->where('status', 'present')->count(),
                    'absent_days' => $attendances->where('status', 'absent')->count(),
                    'half_days' => $attendances->where('status', 'half_day')->count(),
                    'total_working_hours' => $attendances->sum('working_hours'),
                    'total_overtime_hours' => $totalOvertimeHours,
                ],
                'records' => $attendances->map(function ($attendance) {
                    return [
                        'id' => $attendance->id,
                        'attendance_date' => $attendance->attendance_date,
                        'check_in_time' => $attendance->check_in_time,
                        'check_out_time' => $attendance->check_out_time,
                        'working_hours' => $attendance->working_hours,
                        'overtime_hours' => $attendance->overtime_hours,
                        'status' => $attendance->status,
                        'notes' => $attendance->notes,
                        'marked_by' => $attendance->marked_by,
                        'created_at' => $attendance->created_at,
                    ];
                }),
            ],
            'salaries' => [
                'summary' => [
                    'total_records' => $salaries->count(),
                    'last_salary' => $lastSalary ? [
                        'month' => $lastSalary->salary_month->format('Y-m'),
                        'net_salary' => $lastSalary->net_salary,
                        'status' => $lastSalary->status,
                    ] : null,
                    'total_earned' => $salaries->where('status', 'paid')->sum('net_salary'),
                ],
                'records' => $salaries->map(function ($salary) {
                    return [
                        'id' => $salary->id,
                        'salary_month' => $salary->salary_month->format('Y-m'),
                        'basic_salary' => $salary->basic_salary,
                        'overtime_amount' => $salary->overtime_amount,
                        'gross_salary' => $salary->gross_salary,
                        'total_deductions' => $salary->total_deductions,
                        'net_salary' => $salary->net_salary,
                        'transaction_id' => $salary->transaction_id,
                        'status' => $salary->status,
                        'paid_at' => $salary->paid_at,
                        'created_at' => $salary->created_at,
                    ];
                }),
            ],
            'advances' => [
                'summary' => [
                    'total_records' => $advances->count(),
                    'total_advance_amount' => $advances->sum('advance_amount'),
                    'pending_amount' => $pendingAdvances,
                    'approved_count' => $advances->where('status', 'approved')->count(),
                    'paid_count' => $advances->where('paid', true)->count(),
                ],
                'records' => $advances->map(function ($advance) {
                    return [
                        'id' => $advance->id,
                        'advance_amount' => $advance->advance_amount,
                        'reason' => $advance->reason,
                        'requested_date' => $advance->requested_date,
                        'repayment_months' => $advance->repayment_months,
                        'monthly_deduction' => $advance->monthly_deduction,
                        'status' => $advance->status,
                        'paid' => $advance->paid,
                        'approved_by' => $advance->approved_by,
                        'approved_at' => $advance->approved_at,
                        'created_at' => $advance->created_at,
                    ];
                }),
            ],
            'overtimes' => [
                'summary' => [
                    'total_records' => $overtimes->count(),
                    'total_overtime_hours' => $overtimes->sum('overtime_hours'),
                    'total_overtime_amount' => $overtimes->sum('overtime_amount'),
                    'approved_count' => $overtimes->where('status', 'approved')->count(),
                    'pending_count' => $overtimes->where('status', 'pending')->count(),
                ],
                'records' => $overtimes->map(function ($overtime) {
                    return [
                        'id' => $overtime->id,
                        'overtime_date' => $overtime->overtime_date,
                        'overtime_hours' => $overtime->overtime_hours,
                        'hourly_rate' => $overtime->hourly_rate,
                        'overtime_amount' => $overtime->overtime_amount,
                        'description' => $overtime->description,
                        'status' => $overtime->status,
                        'approved_by' => $overtime->approved_by,
                        'created_at' => $overtime->created_at,
                    ];
                }),
            ],
            'leave_requests' => [
                'summary' => [
                    'total_requests' => $leaveRequests->count(),
                    'approved_count' => $leaveRequests->where('status', 'approved')->count(),
                    'pending_count' => $leaveRequests->where('status', 'pending')->count(),
                    'rejected_count' => $leaveRequests->where('status', 'rejected')->count(),
                    'total_leave_days' => $leaveRequests->where('status', 'approved')->sum('total_days'),
                ],
                'records' => $leaveRequests->map(function ($leave) {
                    return [
                        'id' => $leave->id,
                        'leave_type' => $leave->leave_type,
                        'start_date' => $leave->start_date,
                        'end_date' => $leave->end_date,
                        'total_days' => $leave->total_days,
                        'reason' => $leave->reason,
                        'contact_number' => $leave->contact_number,
                        'emergency_contact' => $leave->emergency_contact,
                        'status' => $leave->status,
                        'approved_by' => $leave->approved_by,
                        'created_at' => $leave->created_at,
                    ];
                }),
            ],
            'advance_balances' => [
                'summary' => [
                    'total_records' => $advanceBalances->count(),
                    'current_outstanding' => \App\Models\LabourAdvanceBalance::getOutstandingBalance($labourId, date('Y-m')),
                    'total_advance_taken' => $advanceBalances->sum('advance_taken'),
                    'total_advance_repaid' => $advanceBalances->sum('advance_repaid'),
                ],
                'records' => $advanceBalances->map(function ($balance) {
                    return [
                        'id' => $balance->id,
                        'balance_month' => $balance->balance_month,
                        'opening_balance' => $balance->opening_balance,
                        'advance_taken' => $balance->advance_taken,
                        'advance_repaid' => $balance->advance_repaid,
                        'closing_balance' => $balance->closing_balance,
                        'advance_details' => $balance->advance_details,
                        'repayment_details' => $balance->repayment_details,
                        'created_at' => $balance->created_at,
                    ];
                }),
            ],
            'current_month_projections' => $currentMonthCalculations,
        ];
    }

    /**
     * Generate monthly report data for PDF
     */
    public function generateMonthlyReportData($labour, $company, string $month): array
    {
        $monthStart = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $monthEnd = \Carbon\Carbon::createFromFormat('Y-m', $month)->endOfMonth();

        // 1. Days worked in selected month
        $attendances = $labour->attendances()
            ->whereBetween('attendance_date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->get();

        $daysWorked = $attendances->where('status', 'present')->count() +
            ($attendances->where('status', 'half_day')->count() * 0.5);

        // 2. Overtime days/hours in selected month
        $overtimeRecords = $labour->overtimes()
            ->whereBetween('overtime_date', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->get();

        $totalOvertimeHours = $overtimeRecords->sum('overtime_hours');
        $totalOvertimeAmount = $overtimeRecords->sum('overtime_amount');

        // 3. Advances taken in selected month
        $advancesThisMonth = $labour->advances()
            ->whereBetween('created_at', [$monthStart->format('Y-m-d'), $monthEnd->format('Y-m-d')])
            ->get();

        $advanceAmountThisMonth = $advancesThisMonth->sum('advance_amount');

        // 4. Previous pending advances (before selected month)
        $previousPendingAdvances = \App\Models\LabourAdvanceBalance::getOutstandingBalance($labour->id, $month);

        // 5. Salary generated for the month
        $salaryRecord = $labour->salaryRecords()
            ->where('salary_month', $monthStart->format('Y-m') . '-01')
            ->first();

        $salaryGenerated = $salaryRecord ? $salaryRecord->net_salary : 0;

        // 6. Salary paid
        $salaryPaid = $salaryRecord && $salaryRecord->status === 'paid' ? $salaryRecord->net_salary : 0;

        // 7. Pending salary
        $pendingSalary = $salaryGenerated - $salaryPaid;

        return [
            'month' => $month,
            'month_name' => $monthStart->format('F Y'),
            'days_worked' => $daysWorked,
            'total_working_days_in_month' => $monthStart->daysInMonth,
            'overtime_hours' => $totalOvertimeHours,
            'overtime_amount' => $totalOvertimeAmount,
            'advance_taken_this_month' => $advanceAmountThisMonth,
            'previous_pending_advances' => $previousPendingAdvances,
            'salary_generated' => $salaryGenerated,
            'salary_paid' => $salaryPaid,
            'pending_salary' => $pendingSalary,
            'basic_salary_rate' => $labour->basic_salary ?? 0,
            'daily_wage_rate' => ($labour->basic_salary ?? 0) / 30,
            'total_present_days' => $attendances->where('status', 'present')->count(),
            'total_half_days' => $attendances->where('status', 'half_day')->count(),
            'total_absent_days' => $attendances->where('status', 'absent')->count(),
            'total_working_hours' => $attendances->sum('working_hours'),
        ];
    }
}
