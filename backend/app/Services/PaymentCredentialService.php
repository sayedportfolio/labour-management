<?php

namespace App\Services;

use App\Services\Contracts\PaymentCredentialServiceInterface;
use App\Repositories\Contracts\PaymentCredentialRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PaymentCredentialService implements PaymentCredentialServiceInterface
{
    protected $PaymentCredentialRepository;

    public function __construct(PaymentCredentialRepositoryInterface $PaymentCredentialRepository)
    {
        $this->PaymentCredentialRepository = $PaymentCredentialRepository;
    }

    public function getAll(): Collection
    {
        return $this->PaymentCredentialRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\PaymentCredential::query();

        foreach ($conditions as $field => $value) {
            $query = $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->PaymentCredentialRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->PaymentCredentialRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->PaymentCredentialRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->PaymentCredentialRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->PaymentCredentialRepository->findWhere($conditions);
    }
}
