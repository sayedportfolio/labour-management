<?php

namespace App\Repositories\Eloquent;

use App\Models\SalaryAllowance;
use App\Repositories\Contracts\SalaryAllowanceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SalaryAllowanceRepository implements SalaryAllowanceRepositoryInterface
{
    protected $model;

    public function __construct(SalaryAllowance $model)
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
        $item = $this->find($id);
        if ($item) {
            $item->update($data);
            return $item;
        }
        return null;
    }

    public function delete($id): bool
    {
        $item = $this->find($id);
        if ($item) {
            $item->delete();
            return true;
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
        $query = $this->model->newQuery();

        foreach ($conditions as $key => $value) {
            $query->where($key, $value);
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

    public function getByCompany(int $companyId, array $options = [])
    {
        $query = $this->model->where('company_id', $companyId);

        if (isset($options['active']) && $options['active']) {
            $query->active();
        }

        if (isset($options['type'])) {
            $query->where('type', $options['type']);
        }

        return $query->orderBy('sort_order')->get();
    }

    public function getActiveByCompany(int $companyId)
    {
        return $this->getByCompany($companyId, ['active' => true]);
    }
}
