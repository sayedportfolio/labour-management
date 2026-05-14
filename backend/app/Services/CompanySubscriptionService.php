<?php

namespace App\Services;

use App\Services\Contracts\CompanySubscriptionServiceInterface;
use App\Repositories\Contracts\CompanySubscriptionRepositoryInterface;
use App\Models\CompanySubscription;
use App\Models\Company;
use App\Models\Labour;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class CompanySubscriptionService implements CompanySubscriptionServiceInterface
{
    protected $CompanySubscriptionRepository;

    public function __construct(CompanySubscriptionRepositoryInterface $CompanySubscriptionRepository)
    {
        $this->CompanySubscriptionRepository = $CompanySubscriptionRepository;
    }

    public function getAll(): Collection
    {
        return $this->CompanySubscriptionRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = CompanySubscription::query();

        foreach ($conditions as $field => $value) {
            if ($field === 'company_id') {
                $query->where('company_id', $value);
            } elseif ($field === 'status') {
                $query->where('status', $value);
            } elseif ($field === 'plan_id') {
                $query->where('subscription_plan_id', $value);
            } else {
                $query->where($field, $value);
            }
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->CompanySubscriptionRepository->find($id);
    }

    public function create(array $data)
    {
        $company = Company::find($data['company_id']);
        $plan = \App\Models\SubscriptionPlan::find($data['subscription_plan_id']);

        if (!$company || !$plan) {
            throw new \Exception('Company or subscription plan not found');
        }

        // Check if company already has an active subscription
        $existingSubscription = CompanySubscription::byCompany($company->id)->active()->first();
        if ($existingSubscription) {
            throw new \Exception('Company already has an active subscription');
        }

        // Set subscription dates
        $now = now();
        $data['current_period_start'] = $now;
        $data['current_period_end'] = $this->calculatePeriodEnd($now, $plan->billing_cycle);
        $data['ends_at'] = $data['current_period_end'];
        $data['max_labour_limit'] = $plan->max_labours;
        $data['current_labour_count'] = Labour::byEmployer($company->id)->active()->count();
        $data['features_used'] = [];

        // Handle trial period
        if ($plan->trial_days > 0 && !isset($data['trial_ends_at'])) {
            $data['status'] = 'trial';
            $data['trial_ends_at'] = $now->copy()->addDays($plan->trial_days);
        } else {
            $data['status'] = 'active';
        }

        $subscription = $this->CompanySubscriptionRepository->create($data);

        Log::info('Company subscription created', [
            'company_id' => $company->id,
            'subscription_id' => $subscription->id,
            'plan_id' => $plan->id,
            'status' => $subscription->status
        ]);

        return $subscription;
    }

    public function update($id, array $data)
    {
        $subscription = $this->findById($id);
        if (!$subscription) {
            return null;
        }

        return $this->CompanySubscriptionRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        $subscription = $this->findById($id);
        if (!$subscription) {
            return false;
        }

        // Only allow deletion of cancelled or expired subscriptions
        if (!in_array($subscription->status, ['cancelled', 'expired'])) {
            throw new \Exception('Cannot delete active subscription');
        }

        return $this->CompanySubscriptionRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        $query = CompanySubscription::query();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->get();
    }

    /**
     * Subscribe company to a plan
     */
    public function subscribe(int $companyId, int $planId, array $options = []): CompanySubscription
    {
        $company = Company::find($companyId);
        $plan = \App\Models\SubscriptionPlan::find($planId);

        if (!$company || !$plan) {
            throw new \Exception('Company or subscription plan not found');
        }

        if (!$plan->isActive()) {
            throw new \Exception('Subscription plan is not active');
        }

        $subscriptionData = [
            'company_id' => $companyId,
            'subscription_plan_id' => $planId,
            'auto_renew' => $options['auto_renew'] ?? true,
            'payment_method' => $options['payment_method'] ?? 'online',
        ];

        return $this->create($subscriptionData);
    }

    /**
     * Cancel company subscription
     */
    public function cancel(int $companyId, string $reason = null): bool
    {
        // Allow cancelling both active and trial subscriptions
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (!$subscription) {
            throw new \Exception('No active subscription found');
        }

        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
            'auto_renew' => false,
        ]);

        Log::info('Company subscription cancelled', [
            'company_id' => $companyId,
            'subscription_id' => $subscription->id,
            'reason' => $reason,
            'was_trial' => $subscription->status === 'trial'
        ]);

        return true;
    }

    /**
     * Renew company subscription
     */
    public function renew(int $companyId): CompanySubscription
    {
        $subscription = CompanySubscription::byCompany($companyId)->active()->first();

        if (!$subscription) {
            throw new \Exception('No active subscription found');
        }

        $plan = $subscription->subscriptionPlan;
        $now = now();

        $subscription->update([
            'current_period_start' => $now,
            'current_period_end' => $this->calculatePeriodEnd($now, $plan->billing_cycle),
            'ends_at' => $this->calculatePeriodEnd($now, $plan->billing_cycle),
            'status' => 'active',
        ]);

        Log::info('Company subscription renewed', [
            'company_id' => $companyId,
            'subscription_id' => $subscription->id,
            'new_end_date' => $subscription->ends_at
        ]);

        return $subscription;
    }

    /**
     * Upgrade/downgrade subscription plan
     */
    public function changePlan(int $companyId, int $newPlanId): CompanySubscription
    {
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();
        $newPlan = \App\Models\SubscriptionPlan::find($newPlanId);

        if (!$subscription || !$newPlan) {
            throw new \Exception('Subscription or new plan not found');
        }

        if (!$newPlan->isActive()) {
            throw new \Exception('New subscription plan is not active');
        }

        // Check if there's already a cancelled subscription with the target plan
        $existingCancelledSubscription = CompanySubscription::byCompany($companyId)
            ->where('subscription_plan_id', $newPlanId)
            ->where('status', 'cancelled')
            ->first();

        if ($existingCancelledSubscription) {
            // If there's a cancelled subscription with the same plan, reactivate it instead
            $now = now();
            $newPeriodEnd = $this->calculatePeriodEnd($now, $newPlan->billing_cycle);

            $existingCancelledSubscription->update([
                'status' => $subscription->status,
                'current_period_start' => $now,
                'current_period_end' => $newPeriodEnd,
                'ends_at' => $newPeriodEnd,
                'cancelled_at' => null,
                'cancellation_reason' => null,
                'auto_renew' => $subscription->auto_renew,
                'max_labour_limit' => $newPlan->max_labours,
            ]);

            // Cancel the old subscription
            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => 'Plan changed',
                'auto_renew' => false,
            ]);

            Log::info('Company subscription reactivated (plan change)', [
                'company_id' => $companyId,
                'old_subscription_id' => $subscription->id,
                'new_subscription_id' => $existingCancelledSubscription->id,
                'old_plan_id' => $subscription->subscription_plan_id,
                'new_plan_id' => $newPlanId
            ]);

            return $existingCancelledSubscription;
        }

        // Create new subscription with new plan
        $newSubscriptionData = [
            'company_id' => $companyId,
            'subscription_plan_id' => $newPlanId,
            'status' => $subscription->status,
            'auto_renew' => $subscription->auto_renew,
            'payment_method' => $subscription->payment_method,
        ];

        $newSubscription = $this->create($newSubscriptionData);

        // Cancel old subscription
        $subscription->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => 'Plan changed',
            'auto_renew' => false,
        ]);

        Log::info('Company subscription plan changed', [
            'company_id' => $companyId,
            'old_subscription_id' => $subscription->id,
            'new_subscription_id' => $newSubscription->id,
            'old_plan_id' => $subscription->subscription_plan_id,
            'new_plan_id' => $newPlanId
        ]);

        return $newSubscription;
    }

    /**
     * Check if company has access to specific feature
     */
    public function hasFeatureAccess(int $companyId, string $feature): bool
    {
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (!$subscription) {
            return false;
        }

        $plan = $subscription->subscriptionPlan;
        if (!$plan) {
            return false;
        }

        $features = $plan->features ?? [];
        return in_array($feature, $features);
    }

    /**
     * Check if company can add more labours
     */
    public function canAddLabour(int $companyId): bool
    {
        // Include both active and trial subscriptions
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (!$subscription) {
            return false;
        }

        return $subscription->canAddLabour();
    }

    /**
     * Get company subscription details
     */
    public function getCompanySubscription(int $companyId): ?CompanySubscription
    {
        // Return active or trial subscriptions (both are considered "current")
        return CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();
    }

    /**
     * Get subscription usage statistics
     */
    public function getSubscriptionUsage(int $companyId): array
    {
        // Include both active and trial subscriptions
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (!$subscription) {
            return [
                'has_subscription' => false,
                'status' => null,
                'plan' => null,
                'usage' => null
            ];
        }

        $labourCount = Labour::byEmployer($companyId)->active()->count();

        // Update the stored labour count to keep it in sync
        if ($subscription->current_labour_count !== $labourCount) {
            $subscription->update(['current_labour_count' => $labourCount]);
        }

        // Calculate remaining labour slots dynamically
        $remainingLabours = max(0, $subscription->max_labour_limit - $labourCount);

        return [
            'has_subscription' => true,
            'status' => $subscription->status,
            'is_trial' => $subscription->onTrial(),
            'trial_ends_at' => $subscription->trial_ends_at,
            'current_period_start' => $subscription->current_period_start,
            'current_period_end' => $subscription->current_period_end,
            'days_remaining' => $subscription->current_period_end ? now()->diffInDays($subscription->current_period_end, false) : null,
            'plan' => [
                'id' => $subscription->subscriptionPlan->id,
                'name' => $subscription->subscriptionPlan->name,
                'price' => $subscription->subscriptionPlan->price,
                'currency' => $subscription->subscriptionPlan->currency,
                'billing_cycle' => $subscription->subscriptionPlan->billing_cycle,
                'max_labours' => $subscription->subscriptionPlan->max_labours,
                'features' => $subscription->subscriptionPlan->features,
            ],
            'usage' => [
                'current_labours' => $labourCount,
                'max_labours' => $subscription->max_labour_limit,
                'remaining_labours' => $remainingLabours,
                'labour_usage_percentage' => $subscription->max_labour_limit > 0 ? round(($labourCount / $subscription->max_labour_limit) * 100, 2) : 0,
            ]
        ];
    }

    /**
     * Update labour count for subscription
     */
    public function updateLabourCount(int $companyId): void
    {
        $subscription = CompanySubscription::byCompany($companyId)->active()->first();

        if ($subscription) {
            $currentCount = Labour::byEmployer($companyId)->active()->count();
            $subscription->update(['current_labour_count' => $currentCount]);
        }
    }

    /**
     * Process expired subscriptions
     */
    public function processExpiredSubscriptions(): int
    {
        $expiredSubscriptions = CompanySubscription::where('ends_at', '<', now())
            ->where('status', 'active')
            ->get();

        $count = 0;
        foreach ($expiredSubscriptions as $subscription) {
            $subscription->update(['status' => 'expired']);
            $count++;

            Log::info('Subscription expired', [
                'subscription_id' => $subscription->id,
                'company_id' => $subscription->company_id,
                'plan_name' => $subscription->subscriptionPlan->name
            ]);
        }

        return $count;
    }

    /**
     * Process ending trials
     */
    public function processEndingTrials(): int
    {
        $endingTrials = CompanySubscription::where('trial_ends_at', '<=', now())
            ->where('status', 'trial')
            ->get();

        $count = 0;
        foreach ($endingTrials as $subscription) {
            if ($subscription->auto_renew) {
                // Convert to paid subscription
                $subscription->update([
                    'status' => 'active',
                    'trial_ends_at' => null
                ]);
            } else {
                // End trial
                $subscription->update([
                    'status' => 'expired',
                    'ends_at' => $subscription->trial_ends_at
                ]);
            }
            $count++;
        }

        return $count;
    }

    /**
     * Get subscription statistics
     */
    public function getSubscriptionStats(): array
    {
        $totalSubscriptions = CompanySubscription::count();
        $activeSubscriptions = CompanySubscription::active()->count();
        $trialSubscriptions = CompanySubscription::byStatus('trial')->count();
        $cancelledSubscriptions = CompanySubscription::cancelled()->count();
        $expiredSubscriptions = CompanySubscription::byStatus('expired')->count();

        $expiringSoon = CompanySubscription::expiringSoon(7)->count();

        $totalRevenue = CompanySubscription::active()
            ->join('subscription_plans', 'company_subscriptions.subscription_plan_id', '=', 'subscription_plans.id')
            ->sum('subscription_plans.price');

        $planBreakdown = CompanySubscription::active()
            ->with('subscriptionPlan')
            ->get()
            ->groupBy('subscriptionPlan.name')
            ->map(function ($subscriptions, $planName) {
                return [
                    'plan_name' => $planName,
                    'count' => $subscriptions->count(),
                    'revenue' => $subscriptions->sum(fn($sub) => $sub->subscriptionPlan->price)
                ];
            })
            ->values();

        return [
            'total_subscriptions' => $totalSubscriptions,
            'active_subscriptions' => $activeSubscriptions,
            'trial_subscriptions' => $trialSubscriptions,
            'cancelled_subscriptions' => $cancelledSubscriptions,
            'expired_subscriptions' => $expiredSubscriptions,
            'expiring_soon' => $expiringSoon,
            'total_revenue' => $totalRevenue,
            'plan_breakdown' => $planBreakdown,
        ];
    }

    /**
     * Calculate period end date based on billing cycle
     */
    private function calculatePeriodEnd(Carbon $startDate, string $billingCycle): Carbon
    {
        return match ($billingCycle) {
            'monthly' => $startDate->copy()->addMonth(),
            'quarterly' => $startDate->copy()->addMonths(3),
            'yearly' => $startDate->copy()->addYear(),
            default => $startDate->copy()->addMonth()
        };
    }

    /**
     * Check subscription limits before allowing operations
     */
    public function checkLimits(int $companyId, string $operation, array $data = []): bool
    {
        // Include both active and trial subscriptions
        $subscription = CompanySubscription::byCompany($companyId)
            ->whereIn('status', ['active', 'trial'])
            ->first();

        if (!$subscription) {
            return false;
        }

        switch ($operation) {
            case 'add_labour':
                return $subscription->canAddLabour();

            case 'use_feature':
                $feature = $data['feature'] ?? '';
                return $this->hasFeatureAccess($companyId, $feature);

            default:
                return true;
        }
    }
}
