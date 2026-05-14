<?php

namespace App\Services;

use App\Services\Contracts\RoleServiceInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class RoleService implements RoleServiceInterface
{
    protected $RoleRepository;

    public function __construct(RoleRepositoryInterface $RoleRepository)
    {
        $this->RoleRepository = $RoleRepository;
    }

    public function getAll(): Collection
    {
        return $this->RoleRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\Role::query();

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->RoleRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->RoleRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->RoleRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->RoleRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->RoleRepository->findWhere($conditions);
    }
}
