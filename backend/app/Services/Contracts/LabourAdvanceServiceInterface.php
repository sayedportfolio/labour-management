<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LabourAdvanceServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);

    // Approval workflow methods
    public function approveAdvance(int $advanceId, int $approverId, array $notes = []): \App\Models\LabourAdvance;
    public function rejectAdvance(int $advanceId, int $approverId, string $reason): \App\Models\LabourAdvance;

    // Advance management methods
    public function getPendingAdvances(int $companyId): Collection;
    public function getActiveAdvances(int $labourId): Collection;
    public function calculateMonthlyBalance(int $labourId, string $yearMonth): array;
    public function getAdvanceStatistics(int $companyId): array;
}
