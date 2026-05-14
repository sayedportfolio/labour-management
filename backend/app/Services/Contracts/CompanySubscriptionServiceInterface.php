<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CompanySubscriptionServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function subscribe(int $companyId, int $planId, array $options = []): \App\Models\CompanySubscription;
    public function cancel(int $companyId, string $reason = null): bool;
    public function renew(int $companyId): \App\Models\CompanySubscription;
    public function changePlan(int $companyId, int $newPlanId): \App\Models\CompanySubscription;
    public function hasFeatureAccess(int $companyId, string $feature): bool;
    public function canAddLabour(int $companyId): bool;
    public function getCompanySubscription(int $companyId);
    public function getSubscriptionUsage(int $companyId): array;
    public function updateLabourCount(int $companyId): void;
    public function processExpiredSubscriptions(): int;
    public function processEndingTrials(): int;
    public function getSubscriptionStats(): array;
    public function checkLimits(int $companyId, string $operation, array $data = []): bool;
}
