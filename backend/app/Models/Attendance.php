<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Attendance extends Model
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
        'attendance_date',
        'check_in_time',
        'check_out_time',
        'working_hours',
        'overtime_hours',
        'status',
        'notes',
        'marked_by_type',
        'marked_by',
        'location_data',
        'is_verified',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'check_in_time' => 'datetime',
            'check_out_time' => 'datetime',
            'working_hours' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'location_data' => 'array',
            'is_verified' => 'boolean',
        ];
    }

    /**
     * Get the company that owns the attendance.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the labour that owns the attendance.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Get the user who marked the attendance.
     */
    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }

    /**
     * Get the overtime records associated with this attendance.
     */
    public function overtimes()
    {
        return $this->hasMany(LabourOvertime::class);
    }

    /**
     * Check if attendance is present
     */
    public function isPresent(): bool
    {
        return $this->status === 'present' || $this->status === 'half_day';
    }

    /**
     * Check if attendance has overtime
     */
    public function hasOvertime(): bool
    {
        return $this->overtime_hours > 0;
    }

    /**
     * Calculate total hours worked including overtime
     */
    public function getTotalHoursWorked(): float
    {
        return $this->working_hours + $this->overtime_hours;
    }

    /**
     * Scope to get present attendances
     */
    public function scopePresent($query)
    {
        return $query->whereIn('status', ['present', 'half_day']);
    }

    /**
     * Scope to get absent attendances
     */
    public function scopeAbsent($query)
    {
        return $query->where('status', 'absent');
    }

    /**
     * Scope to get attendances with overtime
     */
    public function scopeWithOvertime($query)
    {
        return $query->where('overtime_hours', '>', 0);
    }

    /**
     * Scope to get attendances by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get attendances by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }

    /**
     * Scope to get attendances by date
     */
    public function scopeByDate($query, string $date)
    {
        return $query->where('attendance_date', $date);
    }

    /**
     * Scope to get attendances by date range
     */
    public function scopeByDateRange($query, string $startDate, string $endDate)
    {
        return $query->whereBetween('attendance_date', [$startDate, $endDate]);
    }
}
