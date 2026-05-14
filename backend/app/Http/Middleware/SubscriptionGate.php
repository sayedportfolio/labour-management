<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Services\Contracts\CompanySubscriptionServiceInterface;

class SubscriptionGate
{
    protected $subscriptionService;

    public function __construct(CompanySubscriptionServiceInterface $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$features): Response
    {
        $user = Auth::user();

        // Skip check for super admins
        if ($user && $user->hasRole('super_admin')) {
            return $next($request);
        }

        // Get company from authenticated user
        $company = $user->company ?? null;

        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company not found',
                'error' => 'NO_COMPANY'
            ], 403);
        }

        // Check if company has active subscription
        $subscription = $this->subscriptionService->getCompanySubscription($company->id);

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscription found. Please subscribe to a plan to access this feature.',
                'error' => 'NO_SUBSCRIPTION',
                'data' => [
                    'subscription_required' => true,
                    'redirect_to' => '/subscription/plans'
                ]
            ], 403);
        }

        // Check if subscription is active or in trial
        if (!$subscription->isActive() && !$subscription->onTrial()) {
            return response()->json([
                'success' => false,
                'message' => 'Your subscription is not active. Please renew your subscription.',
                'error' => 'SUBSCRIPTION_INACTIVE',
                'data' => [
                    'subscription_status' => $subscription->status,
                    'subscription_required' => true,
                    'redirect_to' => '/subscription/renew'
                ]
            ], 403);
        }

        // Check if subscription has expired
        if ($subscription->isExpired()) {
            return response()->json([
                'success' => false,
                'message' => 'Your subscription has expired. Please renew to continue using the service.',
                'error' => 'SUBSCRIPTION_EXPIRED',
                'data' => [
                    'subscription_status' => 'expired',
                    'subscription_required' => true,
                    'redirect_to' => '/subscription/renew'
                ]
            ], 403);
        }

        // Check specific feature access if features are specified
        if (!empty($features)) {
            foreach ($features as $feature) {
                if (!$this->subscriptionService->hasFeatureAccess($company->id, $feature)) {
                    return response()->json([
                        'success' => false,
                        'message' => "The '{$feature}' feature is not available in your current subscription plan.",
                        'error' => 'FEATURE_NOT_AVAILABLE',
                        'data' => [
                            'required_feature' => $feature,
                            'upgrade_required' => true,
                            'current_plan' => $subscription->subscriptionPlan->name ?? 'Unknown',
                            'redirect_to' => '/subscription/upgrade'
                        ]
                    ], 403);
                }
            }
        }

        // Add subscription info to request for controllers to use
        $request->merge([
            'subscription' => $subscription,
            'company_subscription' => $subscription
        ]);

        return $next($request);
    }
}
