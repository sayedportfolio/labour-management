<?php

namespace App\Services;

use App\Services\Contracts\UserServiceInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class UserService implements UserServiceInterface
{
    protected $UserRepository;

    public function __construct(UserRepositoryInterface $UserRepository)
    {
        $this->UserRepository = $UserRepository;
    }

    public function getAll(): Collection
    {
        return $this->UserRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->UserRepository->getPaginated($perPage, $conditions);
    }

    public function findById($id)
    {
        return $this->UserRepository->find($id);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->UserRepository->findOneWhere($conditions);
    }

    public function findWhere(array $conditions)
    {
        return $this->UserRepository->findWhere($conditions);
    }

    public function create(array $data)
    {
        return $this->UserRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->UserRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->UserRepository->delete($id);
    }

    public function whereHas(string $relation, callable $callback)
    {
        return $this->UserRepository->whereHas($relation, $callback);
    }

    public function with(array $relations)
    {
        return $this->UserRepository->with($relations);
    }
}
