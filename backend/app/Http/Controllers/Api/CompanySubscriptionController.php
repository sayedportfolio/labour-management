<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\CompanySubscriptionServiceInterface;
use App\Http\Resources\CompanySubscriptionResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class CompanySubscriptionController extends Controller
{
    protected $companySubscriptionService;

    public function __construct(CompanySubscriptionServiceInterface $companySubscriptionService)
    {
        $this->companySubscriptionService = $companySubscriptionService;
    }

    /**
     * Display a listing of company subscriptions.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $conditions = [];

            if ($request->has('status')) {
                $conditions['status'] = $request->status;
            }

            if ($request->has('company_id')) {
                $conditions['company_id'] = $request->company_id;
            }

            $subscriptions = $this->companySubscriptionService->getPaginated($perPage, $conditions);

            return CompanySubscriptionResource::collection($subscriptions->load('subscriptionPlan'));
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve subscription statistics', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Store a newly created company subscription.
     */
    public function store(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'subscription_plan_id' => 'required|exists:subscription_plans,id',
            'auto_renew' => 'nullable|boolean',
            'payment_method' => 'nullable|in:online,challan,credit',
        ]);

        try {
            $subscription = $this->companySubscriptionService->create($request->all());

            return (new CompanySubscriptionResource($subscription))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create company subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Display the specified company subscription.
     */
    public function show($id)
    {
        try {
            $subscription = $this->companySubscriptionService->findById($id);

            if (!$subscription) {
                return response()->json(['message' => 'Company subscription not found'], 404);
            }

            return new CompanySubscriptionResource($subscription->load('subscriptionPlan'));
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve company subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Update the specified company subscription.
     */
    public function update(Request $request, $id)
    {
        try {
            $subscription = $this->companySubscriptionService->update($id, $request->all());

            if (!$subscription) {
                return response()->json(['message' => 'Company subscription not found'], 404);
            }

            return new CompanySubscriptionResource($subscription);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update company subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Remove the specified company subscription.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->companySubscriptionService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Company subscription not found'], 404);
            }

            return response()->json(['message' => 'Company subscription deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete company subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Initiate subscription payment process.
     */
    public function initiateSubscriptionPayment(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'payment_method' => 'required|in:online,challan,credit',
        ]);

        try {
            $companyId = auth()->user()->company->id;
            $plan = \App\Models\SubscriptionPlan::find($request->plan_id);

            if (!$plan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription plan not found'
                ], 404);
            }

            // Create a pending payment record
            $payment = \App\Models\Payment::create([
                'company_id' => $companyId,
                'transaction_id' => 'PENDING_' . strtoupper(uniqid()),
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'payment_type' => 'subscription',
                'gateway_name' => $request->payment_method === 'online' ? 'mock_gateway' : 'challan',
                'description' => "Subscription to {$plan->name} plan",
                'status' => 'pending',
                'due_date' => now()->addDays(7),
                'is_test_mode' => true,
                'metadata' => [
                    'plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'billing_cycle' => $plan->billing_cycle,
                    'subscription_type' => 'new'
                ]
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment initiated successfully',
                'data' => [
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'plan' => [
                        'id' => $plan->id,
                        'name' => $plan->name,
                        'price' => $plan->price,
                        'billing_cycle' => $plan->billing_cycle
                    ],
                    'payment_method' => $request->payment_method
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Process subscription payment (mock payment processing).
     */
    public function processSubscriptionPayment(Request $request)
    {
        $request->validate([
            'payment_id' => 'required|exists:payments,id',
            'card_number' => 'nullable|string|min:16|max:16', // Mock card validation
            'expiry_date' => 'nullable|string|regex:/^\d{2}\/\d{2}$/',
            'cvv' => 'nullable|string|min:3|max:4',
            'card_holder_name' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255', // For challan payments
            'transaction_reference' => 'nullable|string|max:255',
        ]);

        try {
            \Log::info('Processing subscription payment', ['payment_id' => $request->payment_id]);

            $payment = \App\Models\Payment::find($request->payment_id);
            $companyId = auth()->user()->company->id;

            \Log::info('Found payment and company', ['payment_id' => $payment->id, 'company_id' => $companyId]);

            // Verify payment belongs to the company
            if ($payment->company_id !== $companyId) {
                \Log::warning('Unauthorized payment access', ['payment_company' => $payment->company_id, 'user_company' => $companyId]);
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized payment access'
                ], 403);
            }

            if ($payment->status !== 'pending') {
                \Log::warning('Payment already processed', ['payment_status' => $payment->status]);
                return response()->json([
                    'success' => false,
                    'message' => 'Payment already processed'
                ], 400);
            }

            // Mock payment processing - in real implementation, this would integrate with payment gateway
            $paymentSuccessful = true; // For now, always succeed in mock mode

            if ($paymentSuccessful) {
                \Log::info('Payment successful, updating payment record');

                // Update payment status - don't update transaction_id since it was set during creation
                $updateData = [
                    'status' => 'completed',
                    'paid_at' => now(),
                    'processed_at' => now(),
                    'completed_at' => now(),
                    'gateway_transaction_id' => 'GW_' . strtoupper(uniqid()),
                    'reference_number' => $request->transaction_reference ?: 'REF_' . strtoupper(uniqid()),
                    'gateway_response' => [
                        'status' => 'success',
                        'mock_payment' => true,
                        'processed_at' => now()->toISOString()
                    ]
                ];

                $payment->update($updateData);
                \Log::info('Payment record updated successfully');

                // Create subscription
                $planId = $payment->metadata['plan_id'];
                \Log::info('Creating subscription', ['company_id' => $companyId, 'plan_id' => $planId]);

                $subscription = $this->companySubscriptionService->subscribe($companyId, $planId, [
                    'auto_renew' => true,
                    'payment_method' => 'online'
                ]);

                \Log::info('Subscription created successfully', ['subscription_id' => $subscription->id]);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment processed successfully. Subscription activated!',
                    'data' => [
                        'payment' => [
                            'id' => $payment->id,
                            'status' => $payment->status,
                            'transaction_id' => $payment->transaction_id,
                            'paid_at' => $payment->paid_at
                        ],
                        'subscription' => new CompanySubscriptionResource($subscription->load('subscriptionPlan'))
                    ]
                ]);
            } else {
                // Payment failed
                $payment->update([
                    'status' => 'failed',
                    'failure_reason' => 'Mock payment failed',
                    'gateway_response' => [
                        'status' => 'failed',
                        'mock_payment' => true,
                        'error' => 'Payment processing failed'
                    ]
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Payment processing failed. Please try again.'
                ], 400);
            }
        } catch (\Exception $e) {
            \Log::error('Error processing subscription payment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payment_id' => $request->payment_id ?? null
            ]);

            return response()->json([
                'success' => false,
                'message' => 'An error occurred while processing payment. Please try again.'
            ], 500);
        }
    }

    /**
     * Subscribe company to a plan (legacy method - kept for compatibility).
     */
    public function subscribe(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
            'auto_renew' => 'nullable|boolean',
            'payment_method' => 'nullable|in:online,challan,credit',
        ]);

        try {
            $companyId = auth()->user()->company->id;
            $subscription = $this->companySubscriptionService->subscribe($companyId, $request->plan_id, $request->only(['auto_renew', 'payment_method']));

            return response()->json([
                'success' => true,
                'message' => 'Company subscribed successfully',
                'data' => new CompanySubscriptionResource($subscription->load('subscriptionPlan'))
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Cancel company subscription.
     */
    public function cancel(Request $request)
    {
        $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $companyId = auth()->user()->company->id;
            $cancelled = $this->companySubscriptionService->cancel($companyId, $request->reason);

            if ($cancelled) {
                return response()->json([
                    'success' => true,
                    'message' => 'Subscription cancelled successfully'
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel subscription'
            ], 400);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to cancel subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Renew company subscription.
     */
    public function renew()
    {
        try {
            $companyId = auth()->user()->company->id;
            $subscription = $this->companySubscriptionService->renew($companyId);

            return response()->json([
                'success' => true,
                'message' => 'Subscription renewed successfully',
                'data' => new CompanySubscriptionResource($subscription->load('subscriptionPlan'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Change subscription plan.
     */
    public function changePlan(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:subscription_plans,id',
        ]);

        try {
            $companyId = auth()->user()->company->id;
            $subscription = $this->companySubscriptionService->changePlan($companyId, $request->plan_id);

            return response()->json([
                'success' => true,
                'message' => 'Subscription plan changed successfully',
                'data' => new CompanySubscriptionResource($subscription->load('subscriptionPlan'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get current company subscription.
     */
    public function getCurrentSubscription()
    {
        try {
            $companyId = auth()->user()->company->id;
            $subscription = $this->companySubscriptionService->getCompanySubscription($companyId);

            if (!$subscription) {
                return response()->json([
                    'success' => true,
                    'data' => null,
                    'message' => 'No active subscription found'
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => new CompanySubscriptionResource($subscription->load('subscriptionPlan'))
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve current subscription', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get subscription usage statistics.
     */
    public function getUsage()
    {
        try {
            $companyId = auth()->user()->company->id;
            $usage = $this->companySubscriptionService->getSubscriptionUsage($companyId);

            return response()->json([
                'success' => true,
                'data' => $usage
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve subscription usage', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Check if company has access to a feature.
     */
    public function checkFeatureAccess(Request $request)
    {
        $request->validate([
            'feature' => 'required|string',
        ]);

        try {
            $companyId = auth()->user()->company->id;
            $hasAccess = $this->companySubscriptionService->hasFeatureAccess($companyId, $request->feature);

            return response()->json([
                'success' => true,
                'has_access' => $hasAccess,
                'feature' => $request->feature
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to check feature access', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Check if company can add more labours.
     */
    public function canAddLabour()
    {
        try {
            $companyId = auth()->user()->company->id;
            $canAdd = $this->companySubscriptionService->canAddLabour($companyId);

            return response()->json([
                'success' => true,
                'can_add_labour' => $canAdd
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to check labour addition limit', [], 0, $e);
        }
    }

    /**
     * Get subscription statistics (Admin only).
     */
    public function getStats()
    {
        try {
            $stats = $this->companySubscriptionService->getSubscriptionStats();

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve subscription statistics', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Process expired subscriptions (Admin only).
     */
    public function processExpired()
    {
        try {
            $count = $this->companySubscriptionService->processExpiredSubscriptions();

            return response()->json([
                'success' => true,
                'message' => "Processed {$count} expired subscriptions"
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process expired subscriptions', [], 0, $e);
        }
    }

    /**
     * Process ending trials (Admin only).
     */
    public function processEndingTrials()
    {
        try {
            $count = $this->companySubscriptionService->processEndingTrials();

            return response()->json([
                'success' => true,
                'message' => "Processed {$count} ending trials"
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process ending trials', [], 'OPERATION_FAILED', 500, $e);
        }
    }
}
