<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'industry',
        'gst_number',
        'pan_number',
        'address',
        'city',
        'state',
        'pincode',
        'contact_person',
        'contact_person_phone',
        'logo',
        'is_active',
        'settings',
        'subscription_expires_at',
        // Billing address fields
        'billing_name',
        'billing_email',
        'billing_phone',
        'billing_address_line_1',
        'billing_address_line_2',
        'billing_city',
        'billing_state',
        'billing_pincode',
        'billing_country',
        'billing_gst_number',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
            'subscription_expires_at' => 'datetime',
        ];
    }

    /**
     * Get the user associated with this company.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the labours associated with this company.
     */
    public function labours(): HasMany
    {
        return $this->hasMany(Labour::class);
    }

    /**
     * Get the job posts by this company.
     */
    public function jobPosts(): HasMany
    {
        return $this->hasMany(JobPost::class);
    }

    /**
     * Get the company documents.
     */
    public function documents(): HasMany
    {
        return $this->hasMany(CompanyDocument::class);
    }

    /**
     * Get the company subscription.
     */
    public function subscription(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CompanySubscription::class, 'company_id');
    }

    /**
     * Check if company subscription is active.
     */
    public function isSubscriptionActive(): bool
    {
        return $this->subscription_expires_at && $this->subscription_expires_at->isFuture();
    }

    /**
     * Scope to get only active companies.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to get companies with active subscriptions.
     */
    public function scopeWithActiveSubscription($query)
    {
        return $query->where('subscription_expires_at', '>', now());
    }
}
