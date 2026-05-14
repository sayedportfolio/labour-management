<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class LabourDocument extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'labour_id',
        'company_id',
        'document_type',
        'document_number',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'issue_date',
        'expiry_date',
        'status',
        'is_verified',
        'verification_notes',
        'uploaded_by',
        'verified_by',
        'verified_at',
        'notes'
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'verified_at' => 'datetime',
            'is_verified' => 'boolean',
        ];
    }

    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isExpired(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }
    public function scopeExpired($query)
    {
        return $query->where('expiry_date', '<', now());
    }
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }
    public function scopeByType($query, string $type)
    {
        return $query->where('document_type', $type);
    }
}
