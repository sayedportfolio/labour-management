<?php

namespace App\Services\Contracts;

use App\Models\Payment;
use App\Models\PaymentCredential;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PaymentServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);

    // Gateway management
    public function getCompanyGateway(int $companyId): ?PaymentCredential;
    public function getSystemGateway(): ?PaymentCredential;

    // Payment processing
    public function processSubscriptionPayment(int $companyId, float $amount, array $metadata = [], ?int $userId = null): Payment;
    public function processSalaryPayment(int $companyId, int $labourId, float $amount, array $metadata = [], ?int $userId = null): Payment;
    public function processBulkSalaryPayments(int $companyId, array $salaryPayments, ?int $userId = null): array;
    public function processLabourRegistrationPayment(int $labourId, float $amount, ?int $userId = null): Payment;

    // Webhook handling
    public function handleWebhook(string $gatewayName, array $webhookData, string $signature): Payment;

    // Refund
    public function processRefund(int $paymentId, ?float $amount = null, string $reason = ''): Payment;

    // Statistics
    public function getPaymentStatistics(int $companyId = null): array;
}
