<?php

namespace App\Services;

use App\Services\Contracts\LabourDocumentServiceInterface;
use App\Repositories\Contracts\LabourDocumentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LabourDocumentService implements LabourDocumentServiceInterface
{
    protected $LabourDocumentRepository;

    public function __construct(LabourDocumentRepositoryInterface $LabourDocumentRepository)
    {
        $this->LabourDocumentRepository = $LabourDocumentRepository;
    }

    public function getAll(): Collection
    {
        return $this->LabourDocumentRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = \App\Models\LabourDocument::query();

        if (!empty($conditions)) {
            foreach ($conditions as $key => $value) {
                $query = $query->where($key, $value);
            }
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->LabourDocumentRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->LabourDocumentRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->LabourDocumentRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->LabourDocumentRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        // Add business logic here if needed
        $query = $this->LabourDocumentRepository->all();

        foreach ($conditions as $key => $value) {
            $query = $query->where($key, $value);
        }

        return $query->first();
    }
}
