<?php

namespace App\Services;

use App\Services\Contracts\CompanyDocumentServiceInterface;
use App\Repositories\Contracts\CompanyDocumentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanyDocumentService implements CompanyDocumentServiceInterface
{
    protected $CompanyDocumentRepository;

    public function __construct(CompanyDocumentRepositoryInterface $CompanyDocumentRepository)
    {
        $this->CompanyDocumentRepository = $CompanyDocumentRepository;
    }

    public function getAll(): Collection
    {
        return $this->CompanyDocumentRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return \App\Models\CompanyDocument::query()->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->CompanyDocumentRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->CompanyDocumentRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->CompanyDocumentRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->CompanyDocumentRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        // Add business logic here if needed
        $query = \App\Models\CompanyDocument::query();

        foreach ($conditions as $key => $value) {
            $query = $query->where($key, $value);
        }

        return $query->first();
    }
}
