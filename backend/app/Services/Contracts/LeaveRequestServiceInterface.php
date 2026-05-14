<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LeaveRequestServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);

    // Approval workflow methods
    public function approveRequest(int $requestId, int $approverId, array $notes = []): \App\Models\LeaveRequest;
    public function rejectRequest(int $requestId, int $approverId, string $reason): \App\Models\LeaveRequest;

    // Leave balance methods
    public function getLeaveBalance(int $labourId, int $year = null): array;
    public function getLeaveStatistics(int $companyId, int $year = null): array;

    // Leave management methods
    public function getPendingRequests(int $companyId): Collection;
    public function getApprovedRequests(int $labourId, int $year = null): Collection;
}
