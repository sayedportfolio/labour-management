<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\SalaryRecord;

interface SalaryRecordServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function findOneWhere(array $conditions);
    public function byCompany(int $companyId);
    public function byLabour(int $labourId);
    public function byMonth(string $yearMonth);
    public function approved();
    public function pending();
    public function currentMonth();
    public function processBulkSalary(int $companyId, string $yearMonth, int $userId): array;
    public function processIndividualSalary(int $labourId, string $yearMonth, int $companyId, int $userId): SalaryRecord;
}
