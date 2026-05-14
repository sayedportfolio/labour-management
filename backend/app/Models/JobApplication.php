<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobApplication extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'job_post_id',
        'labour_id',
        'cover_letter',
        'additional_info',
        'status',
        'notes',
        'applied_at',
        'reviewed_at',
        'reviewed_by',
        // Interview fields
        'interview_date',
        'interview_time',
        'interview_location',
        'interview_notes',
        'interviewcheduled_by',
        'interview_scheduled_at',
        // Approval fields
        'approved_by',
        'approved_at',
        // Rejection fields
        'rejection_reason',
        'rejected_by',
        'rejected_at',
        // Offer fields
        'offer_salary',
        'offer_start_date',
        'offer_notes',
        'offer_extended_by',
        'offer_extended_at',
        // Other
        'expected_salary',
        'availability_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'additional_info' => 'array',
            'applied_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * Get the job post that this application belongs to.
     */
    public function jobPost(): BelongsTo
    {
        return $this->belongsTo(JobPost::class);
    }

    /**
     * Get the labour that made this application.
     */
    public function labour(): BelongsTo
    {
        return $this->belongsTo(Labour::class);
    }

    /**
     * Get the user who reviewed this application.
     */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /**
     * Check if application is pending
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if application is selected
     */
    public function isSelected(): bool
    {
        return $this->status === 'selected';
    }

    /**
     * Check if application is rejected
     */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    /**
     * Scope to get applications by status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get applications by job post
     */
    public function scopeByJobPost($query, int $jobPostId)
    {
        return $query->where('job_post_id', $jobPostId);
    }

    /**
     * Scope to get applications by labour
     */
    public function scopeByLabour($query, int $labourId)
    {
        return $query->where('labour_id', $labourId);
    }

    /**
     * Scope to get recent applications
     */
    public function scopeRecent($query, int $days = 30)
    {
        return $query->where('applied_at', '>=', now()->subDays($days));
    }

    /**
     * Scope to get applications that need review
     */
    public function scopeNeedsReview($query)
    {
        return $query->where('status', 'pending');
    }
}
