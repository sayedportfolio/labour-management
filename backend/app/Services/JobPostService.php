<?php

namespace App\Services;

use App\Services\Contracts\JobPostServiceInterface;
use App\Repositories\Contracts\JobPostRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class JobPostService implements JobPostServiceInterface
{
    protected $JobPostRepository;

    public function __construct(JobPostRepositoryInterface $JobPostRepository)
    {
        $this->JobPostRepository = $JobPostRepository;
    }

    public function getAll(): Collection
    {
        return $this->JobPostRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->JobPostRepository->getPaginated($perPage, $conditions);
    }

    public function findById($id)
    {
        return $this->JobPostRepository->find($id);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->JobPostRepository->findOneWhere($conditions);
    }

    public function findWhere(array $conditions)
    {
        return $this->JobPostRepository->findWhere($conditions);
    }

    public function create(array $data)
    {
        return $this->JobPostRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->JobPostRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->JobPostRepository->delete($id);
    }

    public function whereHas(string $relation, callable $callback)
    {
        return $this->JobPostRepository->whereHas($relation, $callback);
    }

    public function with(array $relations)
    {
        return $this->JobPostRepository->with($relations);
    }
}
