<?php

namespace App\Services;

use App\Services\Contracts\CompanyServiceInterface;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanyService implements CompanyServiceInterface
{
    protected $CompanyRepository;

    public function __construct(CompanyRepositoryInterface $CompanyRepository)
    {
        $this->CompanyRepository = $CompanyRepository;
    }

    public function getAll(): Collection
    {
        return $this->CompanyRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\Company::query();

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->CompanyRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->CompanyRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->CompanyRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->CompanyRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->CompanyRepository->findWhere($conditions);
    }
}
