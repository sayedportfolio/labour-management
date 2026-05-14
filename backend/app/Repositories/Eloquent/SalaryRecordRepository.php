<?php

namespace App\Repositories\Eloquent;

use App\Models\SalaryRecord;
use App\Repositories\Contracts\SalaryRecordRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SalaryRecordRepository implements SalaryRecordRepositoryInterface
{
    protected $model;

    public function __construct(SalaryRecord $model)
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
            if ($field === 'month' && !empty($value)) {
                $query->where('salary_month', '>=', $value . '-01')
                    ->where('salary_month', '<', date('Y-m-01', strtotime($value . '-01 +1 month')));
            } elseif ($field === 'labour_id' && empty($value)) {
                continue;
            } else {
                $query->where($field, $value);
            }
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

    public function byCompany(int $companyId): Collection
    {
        return $this->model->byCompany($companyId)->get();
    }

    public function byLabour(int $labourId): Collection
    {
        return $this->model->byLabour($labourId)->get();
    }

    public function byMonth(string $yearMonth): Collection
    {
        return $this->model->byMonth($yearMonth)->get();
    }

    public function approved(): Collection
    {
        return $this->model->approved()->get();
    }

    public function pending(): Collection
    {
        return $this->model->pending()->get();
    }

    public function currentMonth(): Collection
    {
        return $this->model->currentMonth()->get();
    }
}
