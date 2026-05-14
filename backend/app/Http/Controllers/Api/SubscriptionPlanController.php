<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\SubscriptionPlanServiceInterface;
use App\Http\Resources\SubscriptionPlanResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class SubscriptionPlanController extends Controller
{
    protected $subscriptionPlanService;

    public function __construct(SubscriptionPlanServiceInterface $subscriptionPlanService)
    {
        $this->subscriptionPlanService = $subscriptionPlanService;
    }

    /**
     * Display a listing of active subscription plans.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $conditions = [];

            if ($request->has('active')) {
                $conditions['active'] = $request->boolean('active');
            }

            if ($request->has('billing_cycle')) {
                $conditions['billing_cycle'] = $request->billing_cycle;
            }

            $plans = $this->subscriptionPlanService->getPaginated($perPage, $conditions);

            return SubscriptionPlanResource::collection($plans);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve subscription plans', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Store a newly created subscription plan.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:subscription_plans,slug',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'billing_cycle' => 'required|in:monthly,quarterly,yearly',
            'max_labours' => 'nullable|integer|min:0',
            'trial_days' => 'nullable|integer|min:0',
            'is_popular' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.labour_profile_management' => 'nullable|boolean',
            'features.attendance_tracking' => 'nullable|boolean',
            'features.salary_management' => 'nullable|boolean',
            'features.advance_management' => 'nullable|boolean',
            'features.overtime_management' => 'nullable|boolean',
            'features.gst_filing' => 'nullable|boolean',
            'features.pf_esi_filing' => 'nullable|boolean',
            'features.advance_reports' => 'nullable|boolean',
            'features.email_support' => 'nullable|boolean',
            'features.push_notifications' => 'nullable|boolean',
            'features.whatsapp_notifications' => 'nullable|boolean',
            'features.mobile_app_access' => 'nullable|boolean',
            'features.dedicated_ca' => 'nullable|boolean',
            'features.unlimited_users' => 'nullable|boolean',
            'features.max_users' => 'nullable|integer|min:0',
        ]);

        try {
            $plan = $this->subscriptionPlanService->create($request->all());

            return (new SubscriptionPlanResource($plan))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create subscription plan', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Display the specified subscription plan.
     */
    public function show($id)
    {
        try {
            $plan = $this->subscriptionPlanService->findById($id);

            if (!$plan) {
                return response()->json(['message' => 'Subscription plan not found'], 404);
            }

            return new SubscriptionPlanResource($plan);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve subscription plan', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Update the specified subscription plan.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:subscription_plans,slug,' . $id,
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'currency' => 'nullable|string|size:3',
            'billing_cycle' => 'sometimes|required|in:monthly,quarterly,yearly',
            'max_labours' => 'nullable|integer|min:0',
            'trial_days' => 'nullable|integer|min:0',
            'is_popular' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:0',
            'features' => 'nullable|array',
            'features.labour_profile_management' => 'nullable|boolean',
            'features.attendance_tracking' => 'nullable|boolean',
            'features.salary_management' => 'nullable|boolean',
            'features.advance_management' => 'nullable|boolean',
            'features.overtime_management' => 'nullable|boolean',
            'features.gst_filing' => 'nullable|boolean',
            'features.pf_esi_filing' => 'nullable|boolean',
            'features.advance_reports' => 'nullable|boolean',
            'features.email_support' => 'nullable|boolean',
            'features.push_notifications' => 'nullable|boolean',
            'features.whatsapp_notifications' => 'nullable|boolean',
            'features.mobile_app_access' => 'nullable|boolean',
            'features.dedicated_ca' => 'nullable|boolean',
            'features.unlimited_users' => 'nullable|boolean',
            'features.max_users' => 'nullable|integer|min:0',
        ]);

        try {
            $plan = $this->subscriptionPlanService->update($id, $request->all());

            if (!$plan) {
                return response()->json(['message' => 'Subscription plan not found'], 404);
            }

            return new SubscriptionPlanResource($plan);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update subscription plan', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Remove the specified subscription plan.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->subscriptionPlanService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Subscription plan not found'], 404);
            }

            return response()->json(['message' => 'Subscription plan deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete subscription plan', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Get active plans for frontend display.
     */
    public function getActivePlans()
    {
        try {
            $plans = $this->subscriptionPlanService->getActivePlans();

            return SubscriptionPlanResource::collection($plans);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve active plans', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Get popular plans.
     */
    public function getPopularPlans()
    {
        try {
            $plans = $this->subscriptionPlanService->getPopularPlans();

            return SubscriptionPlanResource::collection($plans);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve popular plans', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Get plan comparison data.
     */
    public function getPlanComparison()
    {
        try {
            $comparison = $this->subscriptionPlanService->getPlanComparison();

            return response()->json([
                'success' => true,
                'data' => $comparison
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get plan comparison', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Create default subscription plans.
     */
    public function createDefaultPlans()
    {
        try {
            $this->subscriptionPlanService->createDefaultPlans();

            return response()->json([
                'success' => true,
                'message' => 'Default subscription plans created successfully'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create default plans', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Get plan statistics.
     */
    public function getStats()
    {
        try {
            $stats = $this->subscriptionPlanService->getPlanStats();

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get plan statistics', [], 'OPERATION_FAILED', null, $e);
        }
    }
}
