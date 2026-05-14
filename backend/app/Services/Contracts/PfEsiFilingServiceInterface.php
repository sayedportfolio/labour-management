<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface PfEsiFilingServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function generatePfEsiCsvFile(\App\Models\PfEsiFiling $pfEsiFiling): string;
    public function createPfEsiFilingInvoice(\App\Models\PfEsiFiling $pfEsiFiling);
    public function generatePfEsiFiling(int $companyId, string $complianceType, string $yearMonth, int $userId);
    public function getPfEsiStats(int $companyId): array;
    public function checkMinimumWageCompliance(int $companyId, string $yearMonth): array;
}
