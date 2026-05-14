<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentCredential extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'gateway_name',
        'gateway_type',
        'credentials',
        'config',
        'is_active',
        'is_test_mode',
        'last_used_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'config' => 'array',
            'is_active' => 'boolean',
            'is_test_mode' => 'boolean',
            'last_used_at' => 'datetime',
        ];
    }

    /**
     * Get the company that owns the payment credential.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Check if credential is active and not in test mode
     */
    public function isProductionReady(): bool
    {
        return $this->is_active && !$this->is_test_mode;
    }

    /**
     * Scope to get active credentials
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get credentials by gateway
     */
    public function scopeByGateway($query, string $gateway)
    {
        return $query->where('gateway_name', $gateway);
    }

    /**
     * Scope to get credentials by type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('gateway_type', $type);
    }

    /**
     * Scope to get credentials by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }
}
