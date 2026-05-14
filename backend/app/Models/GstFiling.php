<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GstFiling extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'gst_number',
        'gst_return_type',
        'hsn_sac_code',
        'period_start',
        'period_end',
        'gross_turnover',
        'taxable_turnover',
        'cgst_amount',
        'sgst_amount',
        'igst_amount',
        'cess_amount',
        'total_tax_amount',
        'interest_amount',
        'penalty_amount',
        'total_payable_amount',
        'filing_status',
        'due_date',
        'filed_at',
        'filing_reference',
        'verified_at',
        'verification_notes',
        'challan_number',
        'challan_cin',
        'challan_date',
        'bank_reference_number',
        'payment_mode',
        'notes',
        'excel_file_path',
        'excel_generated_at',
        'generated_by',
        'filing_data'
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'filed_at' => 'datetime',
            'verified_at' => 'datetime',
            'challan_date' => 'date',
            'excel_generated_at' => 'datetime',
            'gross_turnover' => 'decimal:2',
            'taxable_turnover' => 'decimal:2',
            'cgst_amount' => 'decimal:2',
            'sgst_amount' => 'decimal:2',
            'igst_amount' => 'decimal:2',
            'cess_amount' => 'decimal:2',
            'total_tax_amount' => 'decimal:2',
            'interest_amount' => 'decimal:2',
            'penalty_amount' => 'decimal:2',
            'total_payable_amount' => 'decimal:2',
            'filing_data' => 'array'
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function isFiled(): bool
    {
        return in_array($this->filing_status, ['filed', 'verified']);
    }
    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isFiled();
    }

    public function scopeFiled($query)
    {
        return $query->whereIn('filing_status', ['filed', 'verified']);
    }
    public function scopePending($query)
    {
        return $query->where('filing_status', 'ready_for_filing');
    }
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
