<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Labour extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'employee_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'aadhaar_number',
        'pan_number',
        'address',
        'city',
        'state',
        'pincode',
        'emergency_contact_name',
        'emergency_contact_phone',
        'bank_account_number',
        'bank_ifsc_code',
        'bank_name',
        'profile_photo',
        'skills',
        'experience',
        'daily_wage_rate',
        'is_verified',
        'is_active',
        'verified_at',
        'current_employer_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'skills' => 'array',
            'daily_wage_rate' => 'decimal:2',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * Get the user that owns the labour.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Get the current employer company.
     */
    public function currentEmployer(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Company::class, 'current_employer_id');
    }

    /**
     * Get the advances for this labour.
     */
    public function advances()
    {
        return $this->hasMany(LabourAdvance::class);
    }

    /**
     * Get the overtime records for this labour.
     */
    public function overtimes()
    {
        return $this->hasMany(LabourOvertime::class);
    }

    /**
     * Get the attendance records for this labour.
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Get the salary records for this labour.
     */
    public function salaryRecords()
    {
        return $this->hasMany(SalaryRecord::class);
    }

    /**
     * Get the documents for this labour.
     */
    public function documents()
    {
        return $this->hasMany(LabourDocument::class);
    }

    /**
     * Get the leave requests for this labour.
     */
    public function leaveRequests()
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Get the full name attribute.
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . ($this->last_name ?? ''));
    }

    /**
     * Check if labour is currently employed.
     */
    public function isEmployed(): bool
    {
        return !is_null($this->current_employer_id);
    }

    /**
     * Scope to get only verified labours.
     */
    public function scopeVerified($query)
    {
        return $query->where('is_verified', true);
    }

    /**
     * Scope to get only active labours.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get labours by employer.
     */
    public function scopeByEmployer($query, int $companyId)
    {
        return $query->where('current_employer_id', $companyId);
    }

    /**
     * Scope to search labours by name or email.
     */
    public function scopeSearch($query, string $searchTerm)
    {
        return $query->where(function ($q) use ($searchTerm) {
            $q->where('first_name', 'like', "%{$searchTerm}%")
                ->orWhere('last_name', 'like', "%{$searchTerm}%")
                ->orWhere('email', 'like', "%{$searchTerm}%");
        });
    }
}
