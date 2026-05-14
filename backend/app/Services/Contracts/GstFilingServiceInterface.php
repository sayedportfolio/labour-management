<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface GstFilingServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function generateGstCsvFile(\App\Models\GstFiling $gstFiling): string;
    public function createGstFilingInvoice(\App\Models\GstFiling $gstFiling);
    public function generateGstFiling(int $companyId, string $gstReturnType, string $yearMonth, int $userId);
    public function getGstStats(int $companyId): array;
}
