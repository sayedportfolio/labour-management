<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\PaymentServiceInterface;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(PaymentServiceInterface $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $items = $this->paymentService->getPaginated($perPage);

            return PaymentResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve payments', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|string|unique:payments,transaction_id',
            'labour_id' => 'nullable|exists:labours,id',
            'payment_type' => 'required|string|max:50',
            'gateway_name' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0',
            'status' => 'required|in:pending,processing,completed,failed,cancelled,refunded',
            'description' => 'nullable|string|max:500',
            'is_test_mode' => 'boolean',
        ]);

        try {
            $data = $request->all();
            $data['company_id'] = auth()->user()->company->id; // Set the company from authenticated user
            $item = $this->paymentService->create($data);

            return (new PaymentResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create payment', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->paymentService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'Payment not found'], 404);
            }

            return new PaymentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve payment', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->paymentService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'Payment not found'], 404);
            }

            return new PaymentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update payment', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->paymentService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Payment not found'], 404);
            }

            return response()->json(['message' => 'Payment deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete payment', [], 0, $e);
        }
    }

    /**
     * Process company subscription payment.
     */
    public function processSubscription(Request $request)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'plan_id' => 'nullable|integer',
            'metadata' => 'nullable|array',
        ]);

        try {
            $user = auth()->user();
            $company = $user?->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $metadata = array_merge($request->input('metadata', []), [
                'plan_id' => $request->input('plan_id'),
            ]);

            $payment = $this->paymentService->processSubscriptionPayment(
                (int) $company->id,
                (float) $request->amount,
                $metadata,
                (int) $user->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Subscription payment processed',
                'data' => new PaymentResource($payment),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process subscription payment', [], 0, $e);
        }
    }

    /**
     * Process salary payment for a single labour.
     */
    public function processSalary(Request $request)
    {
        $request->validate([
            'labour_id' => 'required|exists:labours,id',
            'amount' => 'required|numeric|min:0.01',
            'salary_month' => 'nullable|string',
            'metadata' => 'nullable|array',
        ]);

        try {
            $user = auth()->user();
            $company = $user?->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $metadata = array_merge($request->input('metadata', []), [
                'salary_month' => $request->input('salary_month'),
            ]);

            $payment = $this->paymentService->processSalaryPayment(
                (int) $company->id,
                (int) $request->labour_id,
                (float) $request->amount,
                $metadata,
                (int) $user->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Salary payment processed',
                'data' => new PaymentResource($payment),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process salary payment', [], 0, $e);
        }
    }

    /**
     * Process salary payment in bulk.
     */
    public function processBulkSalary(Request $request)
    {
        $request->validate([
            'payments' => 'required|array|min:1',
            'payments.*.labour_id' => 'required|exists:labours,id',
            'payments.*.amount' => 'required|numeric|min:0.01',
            'salary_month' => 'nullable|string',
        ]);

        try {
            $user = auth()->user();
            $company = $user?->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $payload = collect($request->payments)->map(function ($payment) use ($request) {
                return [
                    'labour_id' => (int) $payment['labour_id'],
                    'amount' => (float) $payment['amount'],
                    'metadata' => [
                        'salary_month' => $request->input('salary_month'),
                    ],
                ];
            })->values()->all();

            $result = $this->paymentService->processBulkSalaryPayments(
                (int) $company->id,
                $payload,
                (int) $user->id
            );

            return response()->json([
                'success' => true,
                'message' => 'Bulk salary payment processed',
                'data' => [
                    'successful' => PaymentResource::collection(collect($result['successful'])),
                    'failed' => $result['failed'],
                    'total_amount' => $result['total_amount'],
                ],
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process bulk salary payment', [], 0, $e);
        }
    }

    /**
     * Handle payment webhook updates.
     */
    public function webhook(Request $request)
    {
        $request->validate([
            'gateway' => 'required|string',
        ]);

        try {
            $signature = (string) ($request->header('X-Signature') ?? '');
            $payment = $this->paymentService->handleWebhook(
                (string) $request->gateway,
                $request->all(),
                $signature
            );

            return response()->json([
                'success' => true,
                'message' => 'Webhook processed',
                'data' => new PaymentResource($payment),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process payment webhook', [], 0, $e);
        }
    }

    /**
     * Process payment refund.
     */
    public function refund(Request $request, $id)
    {
        $request->validate([
            'amount' => 'nullable|numeric|min:0.01',
            'reason' => 'nullable|string|max:500',
        ]);

        try {
            $user = auth()->user();
            $payment = Payment::find($id);

            if (!$payment) {
                return response()->json(['message' => 'Payment not found'], 404);
            }

            if ($user?->hasRole('company')) {
                $companyId = $user->company?->id;
                if (!$companyId || (int) $payment->company_id !== (int) $companyId) {
                    return response()->json(['message' => 'Access denied'], 403);
                }
            }

            $refund = $this->paymentService->processRefund(
                (int) $id,
                $request->filled('amount') ? (float) $request->amount : null,
                (string) $request->input('reason', '')
            );

            return response()->json([
                'success' => true,
                'message' => 'Refund processed',
                'data' => new PaymentResource($refund),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process refund', [], 0, $e);
        }
    }

    /**
     * Get payment statistics for company context.
     */
    public function getStatistics()
    {
        try {
            $user = auth()->user();
            $companyId = $user?->company?->id;

            if (!$companyId && $user?->hasRole('company')) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $stats = $this->paymentService->getPaymentStatistics($companyId);

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve payment statistics', [], 0, $e);
        }
    }
}
