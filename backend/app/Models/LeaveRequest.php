<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'labour_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'contact_number',
        'emergency_contact',
        'status',
        'admin_notes',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'is_paid_leave',
        'leave_balance_deducted',
        'unpaid_leave_days',
        'resumption_date',
        'resumption_notes'
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'resumption_date' => 'date',
            'is_paid_leave' => 'boolean',
            'leave_balance_deducted' => 'decimal:2',
            'unpaid_leave_days' => 'decimal:2',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }
    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
    public function rejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
    public function scopeRejected($query)
    {
        return $query->where('status', 'rejected');
    }
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }
    public function scopeByType($query, string $type)
    {
        return $query->where('leave_type', $type);
    }
    public function scopePaid($query)
    {
        return $query->where('is_paid_leave', true);
    }
    public function scopeUnpaid($query)
    {
        return $query->where('is_paid_leave', false);
    }
}
