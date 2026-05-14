<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabourAdvanceBalance extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'labour_id',
        'balance_month',
        'opening_balance',
        'advance_taken',
        'advance_repaid',
        'closing_balance',
        'advance_details',
        'repayment_details',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance_month' => 'date',
            'opening_balance' => 'decimal:2',
            'advance_taken' => 'decimal:2',
            'advance_repaid' => 'decimal:2',
            'closing_balance' => 'decimal:2',
            'advance_details' => 'array',
            'repayment_details' => 'array',
        ];
    }

    /**
     * Get the company that owns the advance balance.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the labour that owns the advance balance.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Scope to get advance balances by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get advance balances by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }

    /**
     * Scope to get advance balances by month
     */
    public function scopeByMonth($query, string $yearMonth)
    {
        return $query->where('balance_month', $yearMonth . '-01');
    }

    /**
     * Scope to get advance balances with outstanding balance
     */
    public function scopeWithOutstandingBalance($query)
    {
        return $query->where('closing_balance', '>', 0);
    }

    /**
     * Get the outstanding balance for a labour up to a specific month
     */
    public static function getOutstandingBalance(int $labourId, string $upToMonth): float
    {
        $latestBalance = self::byLabour($labourId)
            ->where('balance_month', '<=', $upToMonth . '-01')
            ->orderBy('balance_month', 'desc')
            ->first();

        return $latestBalance ? $latestBalance->closing_balance : 0;
    }

    /**
     * Calculate advance balance for a specific month
     */
    public static function calculateMonthlyBalance(int $companyId, int $labourId, string $yearMonth): array
    {
        $monthStart = \Carbon\Carbon::createFromFormat('Y-m', $yearMonth)->startOfMonth();

        // Get opening balance (closing balance from previous month)
        $previousMonth = $monthStart->copy()->subMonth()->format('Y-m');
        $openingBalance = self::getOutstandingBalance($labourId, $previousMonth);

        // Get advances taken in this month
        $advancesTaken = LabourAdvance::byLabour($labourId)
            ->byCompany($companyId)
            ->whereBetween('advance_date', [
                $monthStart->format('Y-m-d'),
                $monthStart->copy()->endOfMonth()->format('Y-m-d')
            ])
            ->approved()
            ->sum('advance_amount');

        // Get advance repayments from salary deductions this month
        $salaryRecord = SalaryRecord::byLabour($labourId)
            ->byCompany($companyId)
            ->byMonth($yearMonth)
            ->first();

        $advanceRepaid = 0;
        if ($salaryRecord) {
            // Calculate how much was deducted for advances
            $otherDeductions = $salaryRecord->total_deductions -
                $salaryRecord->pf_employee_contribution -
                $salaryRecord->esi_employee_contribution;

            // This is a simplified calculation - in real implementation,
            // we would track which advances were deducted
            $advanceRepaid = min($otherDeductions, $openingBalance + $advancesTaken);
        }

        $closingBalance = $openingBalance + $advancesTaken - $advanceRepaid;

        return [
            'opening_balance' => $openingBalance,
            'advance_taken' => $advancesTaken,
            'advance_repaid' => $advanceRepaid,
            'closing_balance' => max(0, $closingBalance), // Ensure non-negative
        ];
    }
}
