<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface SubscriptionPlanServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function findBySlug(string $slug);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function getActivePlans(): Collection;
    public function getPopularPlans(): Collection;
    public function createDefaultPlans(): void;
    public function getFormattedFeatures(\App\Models\SubscriptionPlan $plan): array;
    public function hasFeature(\App\Models\SubscriptionPlan $plan, string $feature): bool;
    public function getPlanComparison(): array;
    public function getPlanStats(): array;
}
