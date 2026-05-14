<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryDeduction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'name',
        'code',
        'type',
        'amount',
        'percentage',
        'statutory_type',
        'description',
        'is_mandatory',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'percentage' => 'decimal:2',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the company that owns the deduction.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Scope to get active deductions
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get deductions by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get fixed amount deductions
     */
    public function scopeFixed($query)
    {
        return $query->where('type', 'fixed');
    }

    /**
     * Scope to get percentage-based deductions
     */
    public function scopePercentage($query)
    {
        return $query->where('type', 'percentage');
    }

    /**
     * Scope to get statutory deductions
     */
    public function scopeStatutory($query)
    {
        return $query->where('type', 'statutory');
    }

    /**
     * Scope to get mandatory deductions
     */
    public function scopeMandatory($query)
    {
        return $query->where('is_mandatory', true);
    }

    /**
     * Calculate deduction amount based on basic salary
     */
    public function calculateAmount(float $basicSalary, float $grossSalary = null): float
    {
        return match ($this->type) {
            'fixed' => $this->amount ?? 0,
            'percentage' => (($grossSalary ?? $basicSalary) * ($this->percentage ?? 0) / 100),
            'statutory' => $this->calculateStatutoryAmount($basicSalary, $grossSalary),
            default => 0,
        };
    }

    /**
     * Calculate statutory deduction amount
     */
    private function calculateStatutoryAmount(float $basicSalary, float $grossSalary = null): float
    {
        $salary = $grossSalary ?? $basicSalary;

        return match ($this->statutory_type) {
            'pf' => $basicSalary * 0.12, // 12% of basic salary
            'esi' => min($salary * 0.0075, 1500), // 0.75% of gross salary, max 1500
            'professional_tax' => $this->calculateProfessionalTax($salary),
            default => 0,
        };
    }

    /**
     * Calculate professional tax based on salary slabs (example for Indian states)
     */
    private function calculateProfessionalTax(float $salary): float
    {
        // Monthly salary slabs (example for some Indian states)
        if ($salary <= 21000) {
            return 0;
        } elseif ($salary <= 30000) {
            return 135; // Monthly equivalent of quarterly payment
        } elseif ($salary <= 45000) {
            return 315;
        } elseif ($salary <= 60000) {
            return 690;
        } else {
            return 1250;
        }
    }
}
