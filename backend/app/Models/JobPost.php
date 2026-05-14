<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobPost extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_id',
        'title',
        'description',
        'requirements',
        'job_type',
        'work_location',
        'salary_min',
        'salary_max',
        'salary_currency',
        'skill_category',
        'experience_level',
        'required_skills',
        'vacancies',
        'application_deadline',
        'status',
        'benefits',
        'contact_email',
        'contact_phone',
        'is_active',
        'published_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'required_skills' => 'array',
            'salary_min' => 'decimal:2',
            'salary_max' => 'decimal:2',
            'application_deadline' => 'date',
            'published_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the company that owns the job post.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the job applications for this job post.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    /**
     * Check if job post is published
     */
    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->is_active;
    }

    /**
     * Check if job post is expired
     */
    public function isExpired(): bool
    {
        return $this->application_deadline && $this->application_deadline->isPast();
    }

    /**
     * Get available vacancies
     */
    public function getAvailableVacancies(): int
    {
        $filledPositions = $this->applications()->where('status', 'selected')->count();
        return max(0, $this->vacancies - $filledPositions);
    }

    /**
     * Scope to get published jobs
     */
    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_active', true);
    }

    /**
     * Scope to get active jobs
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get jobs by company
     */
    public function scopeByCompany($query, int $companyId)
    {
        return $query->where('company_id', $companyId);
    }

    /**
     * Scope to get jobs by location
     */
    public function scopeByLocation($query, string $location)
    {
        return $query->where('work_location', 'like', "%{$location}%");
    }

    /**
     * Scope to get jobs by salary range
     */
    public function scopeBySalaryRange($query, ?float $min = null, ?float $max = null)
    {
        if ($min !== null) {
            $query->where('salary_max', '>=', $min);
        }
        if ($max !== null) {
            $query->where('salary_min', '<=', $max);
        }
        return $query;
    }
}
