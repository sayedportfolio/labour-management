<?php

namespace App\Services;

use App\Services\Contracts\PaymentServiceInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Models\Payment;
use App\Models\PaymentCredential;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\Labour;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentService implements PaymentServiceInterface
{
    protected $PaymentRepository;

    // Supported payment gateways
    const GATEWAY_RAZORPAY = 'razorpay';
    const GATEWAY_STRIPE = 'stripe';
    const GATEWAY_PAYTM = 'paytm';
    const GATEWAY_CASHFREE = 'cashfree';
    const GATEWAY_SYSTEM = 'system'; // System default gateway

    // Payment types
    const TYPE_SUBSCRIPTION = 'subscription';
    const TYPE_SALARY = 'salary';
    const TYPE_LABOUR_REGISTRATION = 'labour_registration';
    const TYPE_ADVANCE = 'advance';
    const TYPE_INVOICE = 'invoice';

    public function __construct(PaymentRepositoryInterface $PaymentRepository)
    {
        $this->PaymentRepository = $PaymentRepository;
    }

    public function getAll(): Collection
    {
        return $this->PaymentRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return $this->PaymentRepository->getPaginated($perPage);
    }

    public function findById($id)
    {
        return $this->PaymentRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->PaymentRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->PaymentRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->PaymentRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        $query = Payment::query();
        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }
        return $query->get();
    }

    /**
     * Get active payment gateway for a company
     */
    public function getCompanyGateway(int $companyId): ?PaymentCredential
    {
        return PaymentCredential::byCompany($companyId)
            ->active()
            ->orderBy('last_used_at', 'desc')
            ->first();
    }

    /**
     * Get system default gateway for labour registration
     */
    public function getSystemGateway(): ?PaymentCredential
    {
        // System default gateway (no company_id)
        return PaymentCredential::whereNull('company_id')
            ->active()
            ->first();
    }

    /**
     * Process company subscription payment
     */
    public function processSubscriptionPayment(
        int $companyId,
        float $amount,
        array $metadata = [],
        ?int $userId = null
    ): Payment {
        // Get company's payment gateway
        $gateway = $this->getCompanyGateway($companyId);

        if (!$gateway) {
            // Fall back to system gateway
            $gateway = $this->getSystemGateway();
        }

        // Create payment record
        $payment = Payment::create([
            'company_id' => $companyId,
            'amount' => $amount,
            'currency' => 'INR',
            'payment_type' => self::TYPE_SUBSCRIPTION,
            'gateway_name' => $gateway ? $gateway->gateway_name : self::GATEWAY_SYSTEM,
            'transaction_id' => $this->generateTransactionId(self::TYPE_SUBSCRIPTION),
            'status' => 'pending',
            'metadata' => array_merge($metadata, [
                'gateway_id' => $gateway?->id,
                'payment_for' => 'subscription_renewal',
            ]),
            'processed_by' => $userId,
            'is_test_mode' => $gateway?->is_test_mode ?? true,
        ]);

        // Process payment through gateway
        try {
            $gatewayResponse = $this->processGatewayPayment($payment, $gateway);

            $payment->update([
                'status' => $gatewayResponse['status'],
                'gateway_transaction_id' => $gatewayResponse['gateway_transaction_id'] ?? null,
                'gateway_response' => $gatewayResponse,
                'paid_at' => $gatewayResponse['status'] === 'completed' ? now() : null,
            ]);

            // Update gateway last used time
            if ($gateway) {
                $gateway->update(['last_used_at' => now()]);
            }

            Log::info('Subscription payment processed', [
                'payment_id' => $payment->id,
                'company_id' => $companyId,
                'amount' => $amount,
                'gateway' => $payment->gateway_name,
                'status' => $payment->status,
            ]);
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            Log::error('Subscription payment failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $payment->fresh();
    }

    /**
     * Process salary payment to labour
     */
    public function processSalaryPayment(
        int $companyId,
        int $labourId,
        float $amount,
        array $metadata = [],
        ?int $userId = null
    ): Payment {
        // Get company's payment gateway for salary
        $gateway = $this->getCompanyGateway($companyId);

        if (!$gateway) {
            throw new \Exception('No payment gateway configured for salary payments');
        }

        // Create payment record
        $payment = Payment::create([
            'company_id' => $companyId,
            'labour_id' => $labourId,
            'amount' => $amount,
            'currency' => 'INR',
            'payment_type' => self::TYPE_SALARY,
            'gateway_name' => $gateway->gateway_name,
            'transaction_id' => $this->generateTransactionId(self::TYPE_SALARY),
            'status' => 'pending',
            'metadata' => array_merge($metadata, [
                'gateway_id' => $gateway->id,
                'payment_for' => 'salary_payment',
                'salary_month' => $metadata['salary_month'] ?? null,
            ]),
            'processed_by' => $userId,
            'is_test_mode' => $gateway->is_test_mode,
        ]);

        // Get labour bank details for payment
        $labour = Labour::find($labourId);

        try {
            // Process UPI/Bank transfer through gateway
            $gatewayResponse = $this->processSalaryViaGateway($payment, $gateway, [
                'account_number' => $labour->bank_account_number ?? null,
                'ifsc_code' => $labour->ifsc_code ?? null,
                'upi_id' => $labour->upi_id ?? null,
                'beneficiary_name' => $labour->full_name ?? null,
            ]);

            $payment->update([
                'status' => $gatewayResponse['status'],
                'gateway_transaction_id' => $gatewayResponse['gateway_transaction_id'] ?? null,
                'gateway_response' => $gatewayResponse,
                'paid_at' => $gatewayResponse['status'] === 'completed' ? now() : null,
            ]);

            // Update gateway last used time
            $gateway->update(['last_used_at' => now()]);

            Log::info('Salary payment processed', [
                'payment_id' => $payment->id,
                'company_id' => $companyId,
                'labour_id' => $labourId,
                'amount' => $amount,
                'gateway' => $payment->gateway_name,
                'status' => $payment->status,
            ]);
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            Log::error('Salary payment failed', [
                'payment_id' => $payment->id,
                'labour_id' => $labourId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $payment->fresh();
    }

    /**
     * Process bulk salary payments
     */
    public function processBulkSalaryPayments(
        int $companyId,
        array $salaryPayments,
        ?int $userId = null
    ): array {
        $results = [
            'successful' => [],
            'failed' => [],
            'total_amount' => 0,
        ];

        foreach ($salaryPayments as $salaryPayment) {
            try {
                $payment = $this->processSalaryPayment(
                    $companyId,
                    $salaryPayment['labour_id'],
                    $salaryPayment['amount'],
                    $salaryPayment['metadata'] ?? [],
                    $userId
                );

                if ($payment->status === 'completed') {
                    $results['successful'][] = $payment;
                    $results['total_amount'] += $payment->amount;
                } else {
                    $results['failed'][] = [
                        'labour_id' => $salaryPayment['labour_id'],
                        'reason' => $payment->failure_reason,
                    ];
                }
            } catch (\Exception $e) {
                $results['failed'][] = [
                    'labour_id' => $salaryPayment['labour_id'],
                    'reason' => $e->getMessage(),
                ];
            }
        }

        Log::info('Bulk salary payment processed', [
            'company_id' => $companyId,
            'total_payments' => count($salaryPayments),
            'successful' => count($results['successful']),
            'failed' => count($results['failed']),
        ]);

        return $results;
    }

    /**
     * Process labour registration payment
     */
    public function processLabourRegistrationPayment(
        int $labourId,
        float $amount,
        ?int $userId = null
    ): Payment {
        // Use system default gateway for labour registration
        $gateway = $this->getSystemGateway();

        if (!$gateway) {
            throw new \Exception('System payment gateway not configured');
        }

        // Create payment record
        $payment = Payment::create([
            'labour_id' => $labourId,
            'amount' => $amount,
            'currency' => 'INR',
            'payment_type' => self::TYPE_LABOUR_REGISTRATION,
            'gateway_name' => $gateway->gateway_name,
            'transaction_id' => $this->generateTransactionId(self::TYPE_LABOUR_REGISTRATION),
            'status' => 'pending',
            'metadata' => [
                'gateway_id' => $gateway->id,
                'payment_for' => 'labour_registration',
            ],
            'processed_by' => $userId,
            'is_test_mode' => $gateway->is_test_mode,
        ]);

        try {
            $gatewayResponse = $this->processGatewayPayment($payment, $gateway);

            $payment->update([
                'status' => $gatewayResponse['status'],
                'gateway_transaction_id' => $gatewayResponse['gateway_transaction_id'] ?? null,
                'gateway_response' => $gatewayResponse,
                'paid_at' => $gatewayResponse['status'] === 'completed' ? now() : null,
            ]);

            $gateway->update(['last_used_at' => now()]);

            Log::info('Labour registration payment processed', [
                'payment_id' => $payment->id,
                'labour_id' => $labourId,
                'amount' => $amount,
                'status' => $payment->status,
            ]);
        } catch (\Exception $e) {
            $payment->update([
                'status' => 'failed',
                'failure_reason' => $e->getMessage(),
            ]);
            throw $e;
        }

        return $payment->fresh();
    }

    /**
     * Handle payment webhook from gateway
     */
    public function handleWebhook(
        string $gatewayName,
        array $webhookData,
        string $signature
    ): Payment {
        // Verify webhook signature based on gateway
        $isValid = $this->verifyWebhookSignature($gatewayName, $webhookData, $signature);

        if (!$isValid) {
            throw new \Exception('Invalid webhook signature');
        }

        // Find payment by gateway transaction ID
        $payment = Payment::where('gateway_transaction_id', $webhookData['transaction_id'] ?? null)
            ->orWhere('transaction_id', $webhookData['order_id'] ?? null)
            ->first();

        if (!$payment) {
            throw new \Exception('Payment not found');
        }

        // Update payment status based on webhook event
        $event = $webhookData['event'] ?? $webhookData['status'];

        switch ($event) {
            case 'payment.success':
            case 'captured':
                $payment->update([
                    'status' => 'completed',
                    'paid_at' => now(),
                    'gateway_response' => $webhookData,
                ]);
                break;

            case 'payment.failed':
            case 'failed':
                $payment->update([
                    'status' => 'failed',
                    'failure_reason' => $webhookData['error_description'] ?? 'Payment failed',
                    'gateway_response' => $webhookData,
                ]);
                break;

            case 'payment.pending':
            case 'pending':
                $payment->update([
                    'status' => 'pending',
                    'gateway_response' => $webhookData,
                ]);
                break;
        }

        Log::info('Payment webhook processed', [
            'payment_id' => $payment->id,
            'gateway' => $gatewayName,
            'event' => $event,
        ]);

        return $payment->fresh();
    }

    /**
     * Process refund
     */
    public function processRefund(
        int $paymentId,
        ?float $amount = null,
        string $reason = ''
    ): Payment {
        $payment = Payment::findOrFail($paymentId);

        if ($payment->status !== 'completed') {
            throw new \Exception('Can only refund completed payments');
        }

        $refundAmount = $amount ?? $payment->amount;

        if ($refundAmount > $payment->amount) {
            throw new \Exception('Refund amount cannot exceed payment amount');
        }

        // Get gateway for refund
        $gateway = $payment->company_id
            ? $this->getCompanyGateway($payment->company_id)
            : $this->getSystemGateway();

        try {
            // Process refund through gateway
            $refundResponse = $this->processGatewayRefund($payment, $gateway, $refundAmount, $reason);

            // Create refund payment record
            $refundPayment = Payment::create([
                'company_id' => $payment->company_id,
                'labour_id' => $payment->labour_id,
                'amount' => -$refundAmount, // Negative amount for refund
                'currency' => $payment->currency,
                'payment_type' => 'refund',
                'gateway_name' => $payment->gateway_name,
                'transaction_id' => 'REF-' . $this->generateTransactionId('refund'),
                'reference_number' => $payment->transaction_id,
                'gateway_transaction_id' => $refundResponse['refund_id'] ?? null,
                'status' => 'completed',
                'description' => 'Refund for payment: ' . $payment->transaction_id,
                'paid_at' => now(),
                'metadata' => [
                    'original_payment_id' => $payment->id,
                    'refund_reason' => $reason,
                ],
            ]);

            Log::info('Refund processed', [
                'original_payment_id' => $payment->id,
                'refund_payment_id' => $refundPayment->id,
                'amount' => $refundAmount,
            ]);

            return $refundPayment;
        } catch (\Exception $e) {
            Log::error('Refund failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Get payment statistics
     */
    public function getPaymentStatistics(int $companyId = null): array
    {
        $query = Payment::query();

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $payments = $query->get();

        return [
            'total_transactions' => $payments->count(),
            'total_amount' => $payments->sum('amount'),
            'successful' => $payments->where('status', 'completed')->count(),
            'successful_amount' => $payments->where('status', 'completed')->sum('amount'),
            'pending' => $payments->where('status', 'pending')->count(),
            'failed' => $payments->where('status', 'failed')->count(),
            'by_type' => [
                'subscription' => $payments->where('payment_type', self::TYPE_SUBSCRIPTION)->sum('amount'),
                'salary' => $payments->where('payment_type', self::TYPE_SALARY)->sum('amount'),
                'labour_registration' => $payments->where('payment_type', self::TYPE_LABOUR_REGISTRATION)->sum('amount'),
            ],
        ];
    }

    /**
     * Generate unique transaction ID
     */
    private function generateTransactionId(string $prefix): string
    {
        return strtoupper($prefix) . '-' . date('YmdHis') . '-' . rand(1000, 9999);
    }

    /**
     * Process payment through gateway
     */
    private function processGatewayPayment(Payment $payment, ?PaymentCredential $gateway): array
    {
        if (!$gateway) {
            // Mock payment for system gateway
            return [
                'status' => 'completed',
                'gateway_transaction_id' => 'MOCK-' . $payment->transaction_id,
            ];
        }

        // Process based on gateway type
        switch ($gateway->gateway_name) {
            case self::GATEWAY_RAZORPAY:
                return $this->processRazorpayPayment($payment, $gateway);
            case self::GATEWAY_STRIPE:
                return $this->processStripePayment($payment, $gateway);
            case self::GATEWAY_PAYTM:
                return $this->processPaytmPayment($payment, $gateway);
            case self::GATEWAY_CASHFREE:
                return $this->processCashfreePayment($payment, $gateway);
            default:
                throw new \Exception('Unsupported gateway: ' . $gateway->gateway_name);
        }
    }

    /**
     * Process salary via gateway (UPI/Bank transfer)
     */
    private function processSalaryViaGateway(Payment $payment, PaymentCredential $gateway, array $bankDetails): array
    {
        // In production, this would call the actual gateway API
        // For now, return mock response
        return [
            'status' => 'completed',
            'gateway_transaction_id' => 'SALARY-' . $payment->transaction_id,
            'beneficiary_name' => $bankDetails['beneficiary_name'],
            'mode' => $bankDetails['upi_id'] ? 'UPI' : 'IMPS',
        ];
    }

    /**
     * Process Razorpay payment
     */
    private function processRazorpayPayment(Payment $payment, PaymentCredential $gateway): array
    {
        $credentials = $gateway->credentials;

        // Razorpay API integration would go here
        // For now, return mock response
        return [
            'status' => 'completed',
            'gateway_transaction_id' => 'RZP-' . $payment->transaction_id,
            'order_id' => 'order_' . $payment->transaction_id,
        ];
    }

    /**
     * Process Stripe payment
     */
    private function processStripePayment(Payment $payment, PaymentCredential $gateway): array
    {
        // Stripe API integration would go here
        return [
            'status' => 'completed',
            'gateway_transaction_id' => 'stripe_' . $payment->transaction_id,
        ];
    }

    /**
     * Process Paytm payment
     */
    private function processPaytmPayment(Payment $payment, PaymentCredential $gateway): array
    {
        // Paytm API integration would go here
        return [
            'status' => 'completed',
            'gateway_transaction_id' => 'PAYTM-' . $payment->transaction_id,
        ];
    }

    /**
     * Process Cashfree payment
     */
    private function processCashfreePayment(Payment $payment, PaymentCredential $gateway): array
    {
        // Cashfree API integration would go here
        return [
            'status' => 'completed',
            'gateway_transaction_id' => 'CF-' . $payment->transaction_id,
        ];
    }

    /**
     * Process refund through gateway
     */
    private function processGatewayRefund(Payment $payment, ?PaymentCredential $gateway, float $amount, string $reason): array
    {
        // Gateway-specific refund logic would go here
        return [
            'status' => 'completed',
            'refund_id' => 'REFUND-' . uniqid(),
            'amount' => $amount,
        ];
    }

    /**
     * Verify webhook signature
     */
    private function verifyWebhookSignature(string $gatewayName, array $data, string $signature): bool
    {
        // Gateway-specific signature verification
        // In production, this would verify the actual webhook signature
        return true;
    }
}
