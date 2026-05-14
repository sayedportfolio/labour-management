<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PfEsiFiling extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'compliance_type',
        'establishment_code',
        'tan_number',
        'period_start',
        'period_end',
        'total_employees',
        'male_employees',
        'female_employees',
        'contract_employees',
        'total_wages',
        'basic_wages',
        'allowances',
        'employer_contribution',
        'employee_contribution',
        'total_contribution',
        'administrative_charges',
        'edli_charges',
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
        'filing_data',
        'minimum_wages_compliance'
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
            'total_wages' => 'decimal:2',
            'basic_wages' => 'decimal:2',
            'allowances' => 'decimal:2',
            'employer_contribution' => 'decimal:2',
            'employee_contribution' => 'decimal:2',
            'total_contribution' => 'decimal:2',
            'administrative_charges' => 'decimal:2',
            'edli_charges' => 'decimal:2',
            'interest_amount' => 'decimal:2',
            'penalty_amount' => 'decimal:2',
            'total_payable_amount' => 'decimal:2',
            'filing_data' => 'array',
            'minimum_wages_compliance' => 'decimal:2'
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
    public function scopeByType($query, string $type)
    {
        return $query->where('compliance_type', $type);
    }
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
