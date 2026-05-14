<?php

namespace App\Repositories\Eloquent;

use App\Models\CompanySubscription;
use App\Repositories\Contracts\CompanySubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CompanySubscriptionRepository implements CompanySubscriptionRepositoryInterface
{
    protected $model;

    public function __construct(CompanySubscription $model)
    {
        $this->model = $model;
    }

    public function all(): Collection
    {
        return $this->model->all();
    }

    public function find($id)
    {
        return $this->model->find($id);
    }

    public function create(array $data)
    {
        return $this->model->create($data);
    }

    public function update($id, array $data)
    {
        $record = $this->model->find($id);
        if ($record) {
            $record->update($data);
            return $record;
        }
        return null;
    }

    public function delete($id): bool
    {
        $record = $this->model->find($id);
        if ($record) {
            return $record->delete();
        }
        return false;
    }

    public function findWhere(array $conditions): Collection
    {
        return $this->model->where($conditions)->get();
    }

    public function findOneWhere(array $conditions)
    {
        return $this->model->where($conditions)->first();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->model->query();
        
        foreach ($conditions as $field => $value) {
            $query->where($field, $value);
        }
        
        return $query->paginate($perPage);
    }

    public function whereHas(string $relation, callable $callback)
    {
        return $this->model->whereHas($relation, $callback);
    }

    public function with(array $relations)
    {
        return $this->model->with($relations);
    }
}
