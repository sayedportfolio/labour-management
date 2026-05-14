<?php

namespace App\Services;

use App\Services\Contracts\SubscriptionPlanServiceInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class SubscriptionPlanService implements SubscriptionPlanServiceInterface
{
    protected $SubscriptionPlanRepository;

    // Default subscription plans with features
    const DEFAULT_PLANS = [
        [
            'name' => 'Starter Plan',
            'slug' => 'starter',
            'description' => 'Perfect for small construction businesses starting with digital transformation',
            'price' => 299,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 50,
            'trial_days' => 14,
            'is_popular' => false,
            'sort_order' => 1,
            'features' => [
                'labour_profile_management' => true,
                'attendance_tracking' => true,
                'salary_management' => true,
                'advance_management' => true,
                'overtime_management' => true,
                'gst_filing' => true,
                'pf_esi_filing' => true,
                'advance_reports' => true,
                'email_support' => true,
                'push_notifications' => true,
                'whatsapp_notifications' => false,
                'mobile_app_access' => false,
                'dedicated_ca' => false,
                'unlimited_users' => false,
                'max_users' => 5,
            ]
        ],
        [
            'name' => 'Premium Plan',
            'slug' => 'premium',
            'description' => 'Ideal for growing construction companies with advanced features',
            'price' => 499,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 100,
            'trial_days' => 30,
            'is_popular' => true,
            'sort_order' => 2,
            'features' => [
                'labour_profile_management' => true,
                'attendance_tracking' => true,
                'salary_management' => true,
                'advance_management' => true,
                'overtime_management' => true,
                'gst_filing' => true,
                'pf_esi_filing' => true,
                'advance_reports' => true,
                'email_support' => true,
                'push_notifications' => true,
                'whatsapp_notifications' => true,
                'mobile_app_access' => true,
                'dedicated_ca' => false,
                'unlimited_users' => false,
                'max_users' => 10,
            ]
        ],
        [
            'name' => 'Business Plan',
            'slug' => 'business',
            'description' => 'Comprehensive solution for medium to large construction businesses',
            'price' => 1499,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 200,
            'trial_days' => 30,
            'is_popular' => false,
            'sort_order' => 3,
            'features' => [
                'labour_profile_management' => true,
                'attendance_tracking' => true,
                'salary_management' => true,
                'advance_management' => true,
                'overtime_management' => true,
                'gst_filing' => true,
                'pf_esi_filing' => true,
                'advance_reports' => true,
                'email_support' => true,
                'push_notifications' => true,
                'whatsapp_notifications' => true,
                'mobile_app_access' => true,
                'dedicated_ca' => false,
                'unlimited_users' => false,
                'max_users' => 25,
            ]
        ],
        [
            'name' => 'Enterprise Plan',
            'slug' => 'enterprise',
            'description' => 'Complete enterprise solution with dedicated support and unlimited users',
            'price' => 2999,
            'currency' => 'INR',
            'billing_cycle' => 'monthly',
            'max_labours' => 999999, // Large number to represent unlimited
            'trial_days' => 60,
            'is_popular' => false,
            'sort_order' => 4,
            'features' => [
                'labour_profile_management' => true,
                'attendance_tracking' => true,
                'salary_management' => true,
                'advance_management' => true,
                'overtime_management' => true,
                'gst_filing' => true,
                'pf_esi_filing' => true,
                'advance_reports' => true,
                'email_support' => true,
                'push_notifications' => true,
                'whatsapp_notifications' => true,
                'mobile_app_access' => true,
                'dedicated_ca' => true,
                'unlimited_users' => true,
                'max_users' => null,
            ]
        ]
    ];

    public function __construct(SubscriptionPlanRepositoryInterface $SubscriptionPlanRepository)
    {
        $this->SubscriptionPlanRepository = $SubscriptionPlanRepository;
    }

    public function getAll(): Collection
    {
        return $this->SubscriptionPlanRepository->all()->ordered();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\SubscriptionPlan::query()->orderBy('sort_order');

        foreach ($conditions as $field => $value) {
            if ($field === 'active') {
                $query->where('is_active', $value);
            } elseif ($field === 'billing_cycle') {
                $query->where('billing_cycle', $value);
            } else {
                $query->where($field, $value);
            }
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->SubscriptionPlanRepository->find($id);
    }

    public function findBySlug(string $slug)
    {
        return SubscriptionPlan::where('slug', $slug)->first();
    }

    public function create(array $data)
    {
        // Generate slug if not provided
        if (!isset($data['slug']) || empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // Ensure slug is unique
        $originalSlug = $data['slug'];
        $counter = 1;
        while (SubscriptionPlan::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $originalSlug . '-' . $counter;
            $counter++;
        }

        // Set default values
        $data['is_active'] = $data['is_active'] ?? true;
        $data['currency'] = $data['currency'] ?? 'INR';
        $data['billing_cycle'] = $data['billing_cycle'] ?? 'monthly';

        return $this->SubscriptionPlanRepository->create($data);
    }

    public function update($id, array $data)
    {
        $plan = $this->findById($id);
        if (!$plan) {
            return null;
        }

        // Regenerate slug if name changed
        if (isset($data['name']) && $data['name'] !== $plan->name) {
            $data['slug'] = Str::slug($data['name']);

            // Ensure slug is unique
            $originalSlug = $data['slug'];
            $counter = 1;
            while (SubscriptionPlan::where('slug', $data['slug'])->where('id', '!=', $id)->exists()) {
                $data['slug'] = $originalSlug . '-' . $counter;
                $counter++;
            }
        }

        return $this->SubscriptionPlanRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        $plan = $this->findById($id);
        if (!$plan) {
            return false;
        }

        // Check if plan has active subscriptions
        if ($plan->companySubscriptions()->where('status', 'active')->exists()) {
            throw new \Exception('Cannot delete plan with active subscriptions');
        }

        return $this->SubscriptionPlanRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        $query = SubscriptionPlan::query();

        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }

        return $query->get();
    }

    /**
     * Get active subscription plans for frontend display
     */
    public function getActivePlans(): Collection
    {
        return SubscriptionPlan::active()->ordered()->get();
    }

    /**
     * Get popular plans
     */
    public function getPopularPlans(): Collection
    {
        return SubscriptionPlan::active()->popular()->ordered()->get();
    }

    /**
     * Create default subscription plans if they don't exist
     */
    public function createDefaultPlans(): void
    {
        foreach (self::DEFAULT_PLANS as $planData) {
            $existingPlan = SubscriptionPlan::where('slug', $planData['slug'])->first();

            if (!$existingPlan) {
                $this->create($planData);
            } else {
                // Update existing plan with latest features
                $existingPlan->update([
                    'features' => $planData['features'],
                    'price' => $planData['price'],
                    'max_labours' => $planData['max_labours'],
                    'description' => $planData['description'],
                ]);
            }
        }
    }

    /**
     * Get plan features in readable format
     */
    public function getFormattedFeatures(SubscriptionPlan $plan): array
    {
        $features = $plan->features ?? [];

        $formattedFeatures = [];

        // Core Features
        if ($features['labour_profile_management'] ?? false) {
            $formattedFeatures[] = 'Labour Profile Management';
        }
        if ($features['attendance_tracking'] ?? false) {
            $formattedFeatures[] = 'Attendance Tracking';
        }
        if ($features['salary_management'] ?? false) {
            $formattedFeatures[] = 'Salary Management';
        }
        if ($features['advance_management'] ?? false) {
            $formattedFeatures[] = 'Advance Management';
        }
        if ($features['overtime_management'] ?? false) {
            $formattedFeatures[] = 'Overtime Management';
        }

        // Compliance Features
        if ($features['gst_filing'] ?? false) {
            $formattedFeatures[] = 'GST Filing Support';
        }
        if ($features['pf_esi_filing'] ?? false) {
            $formattedFeatures[] = 'PF/ESI Filing Support';
        }

        // Reporting Features
        if ($features['advance_reports'] ?? false) {
            $formattedFeatures[] = 'Advance Reports';
        }

        // Support Features
        if ($features['email_support'] ?? false) {
            $formattedFeatures[] = 'Email Support';
        }
        if ($features['push_notifications'] ?? false) {
            $formattedFeatures[] = 'Push Notifications';
        }
        if ($features['whatsapp_notifications'] ?? false) {
            $formattedFeatures[] = 'WhatsApp Notifications';
        }
        if ($features['mobile_app_access'] ?? false) {
            $formattedFeatures[] = 'Mobile App Access';
        }
        if ($features['dedicated_ca'] ?? false) {
            $formattedFeatures[] = 'Dedicated CA Support';
        }

        // User Limits
        if ($features['unlimited_users'] ?? false) {
            $formattedFeatures[] = 'Unlimited Users';
        } elseif (isset($features['max_users'])) {
            $formattedFeatures[] = 'Up to ' . $features['max_users'] . ' Users';
        }

        return $formattedFeatures;
    }

    /**
     * Check if a plan has a specific feature
     */
    public function hasFeature(SubscriptionPlan $plan, string $feature): bool
    {
        $features = $plan->features ?? [];
        return $features[$feature] ?? false;
    }

    /**
     * Get plan comparison data
     */
    public function getPlanComparison(): array
    {
        $plans = $this->getActivePlans();

        $comparison = [];
        foreach ($plans as $plan) {
            $comparison[$plan->slug] = [
                'id' => $plan->id,
                'name' => $plan->name,
                'price' => $plan->price,
                'currency' => $plan->currency,
                'billing_cycle' => $plan->billing_cycle,
                'max_labours' => $plan->max_labours,
                'trial_days' => $plan->trial_days,
                'is_popular' => $plan->is_popular,
                'features' => $this->getFormattedFeatures($plan),
                'raw_features' => $plan->features,
            ];
        }

        return $comparison;
    }

    /**
     * Get plan statistics
     */
    public function getPlanStats(): array
    {
        $plans = SubscriptionPlan::withCount(['companySubscriptions' => function ($query) {
            $query->where('status', 'active');
        }])->get();

        $stats = [];
        foreach ($plans as $plan) {
            $stats[] = [
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'price' => $plan->price,
                'active_subscriptions' => $plan->company_subscriptions_count,
                'revenue' => $plan->price * $plan->company_subscriptions_count,
            ];
        }

        return [
            'total_plans' => $plans->count(),
            'active_plans' => $plans->where('is_active', true)->count(),
            'total_subscriptions' => $plans->sum('company_subscriptions_count'),
            'total_revenue' => $plans->sum(fn($plan) => $plan->price * $plan->company_subscriptions_count),
            'plan_breakdown' => $stats,
        ];
    }
}
