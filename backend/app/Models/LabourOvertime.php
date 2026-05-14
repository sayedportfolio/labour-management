<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabourOvertime extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'labour_id',
        'attendance_id',
        'overtime_date',
        'overtime_hours',
        'hourly_rate',
        'overtime_amount',
        'overtime_multiplier',
        'overtime_type',
        'description',
        'status',
        'notes',
        'approved_by',
        'approved_at',
        'paid_by',
        'paid_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'overtime_hours' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'overtime_multiplier' => 'decimal:2',
            'overtime_date' => 'date',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Get the company that owns the overtime.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the labour that owns the overtime.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Get the attendance record associated with this overtime.
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * Get the user who approved the overtime.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the user who paid for the overtime.
     */
    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /**
     * Check if overtime is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved' || $this->status === 'paid';
    }

    /**
     * Check if overtime is paid
     */
    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /**
     * Calculate overtime amount based on hours and rate
     */
    public function calculateAmount(): float
    {
        return $this->overtime_hours * $this->hourly_rate * $this->overtime_multiplier;
    }

    /**
     * Scope to get pending overtime
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get approved overtime
     */
    public function scopeApproved($query)
    {
        return $query->whereIn('status', ['approved', 'paid']);
    }

    /**
     * Scope to get paid overtime
     */
    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    /**
     * Scope to get overtime by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get overtime by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }

    /**
     * Scope to get overtime by date range
     */
    public function scopeByDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('overtime_date', [$startDate, $endDate]);
    }
}
