<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabourAdvance extends Model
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
        'advance_amount',
        'installment_amount',
        'total_installments',
        'remaining_installments',
        'remaining_balance',
        'advance_date',
        'start_deduction_date',
        'status',
        'purpose',
        'notes',
        'approved_by',
        'approved_at',
        'processed_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'advance_amount' => 'decimal:2',
            'installment_amount' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'advance_date' => 'date',
            'start_deduction_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * Get the company that owns the advance.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the labour that owns the advance.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Get the user who approved the advance.
     */
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Get the user who processed the advance.
     */
    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    /**
     * Check if advance is approved
     */
    public function isApproved(): bool
    {
        return $this->status === 'approved' || $this->status === 'active' || $this->status === 'completed';
    }

    /**
     * Check if advance is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Scope to get pending advances
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get approved advances
     */
    public function scopeApproved($query)
    {
        return $query->whereIn('status', ['approved', 'active', 'completed']);
    }

    /**
     * Scope to get advances by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get advances by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }
}
