<?php

namespace App\Services;

use App\Services\Contracts\AuditLogServiceInterface;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AuditLogService implements AuditLogServiceInterface
{
    protected $AuditLogRepository;

    public function __construct(AuditLogRepositoryInterface $AuditLogRepository)
    {
        $this->AuditLogRepository = $AuditLogRepository;
    }

    public function getAll(): Collection
    {
        return $this->AuditLogRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\AuditLog::query()->orderBy('created_at', 'desc');

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->AuditLogRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->AuditLogRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->AuditLogRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->AuditLogRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->AuditLogRepository->findWhere($conditions);
    }
}
