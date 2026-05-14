<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryRecord extends Model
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
        'salary_month',
        'total_working_days',
        'present_days',
        'absent_days',
        'working_hours',
        'overtime_hours',
        'basic_salary',
        'allowances', // JSON array of applied allowances
        'deductions', // JSON array of applied deductions
        'gross_salary',
        'total_deductions',
        'net_salary',
        'payment_status',
        'payment_date',
        'payment_method',
        'remarks',
        'transaction_id',
        'status',
        'approved_by',
        'created_at',
        'updated_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'salary_month' => 'date',
            'basic_salary' => 'decimal:2',
            'allowances' => 'array', // JSON array of applied allowances with amounts
            'deductions' => 'array', // JSON array of applied deductions with amounts
            'gross_salary' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    /**
     * Get the company that owns the salary record.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the labour that this salary record belongs to.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Get the user who approved this salary record.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Check if salary record is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /**
     * Check if salary record is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Get attendance percentage
     */
    public function getAttendancePercentage(): float
    {
        return $this->total_working_days > 0
            ? round(($this->present_days / $this->total_working_days) * 100, 2)
            : 0;
    }

    /**
     * Scope to get approved salary records
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to get salary records by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get salary records by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }

    /**
     * Scope to get salary records by month
     */
    public function scopeByMonth($query, string $yearMonth)
    {
        return $query->where('salary_month', $yearMonth . '-01');
    }

    /**
     * Scope to get salary records for current month
     */
    public function scopeCurrentMonth($query)
    {
        return $query->where('salary_month', now()->format('Y-m') . '-01');
    }
}
