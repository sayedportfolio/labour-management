<?php

namespace App\Repositories\Eloquent;

use App\Models\Attendance;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class AttendanceRepository implements AttendanceRepositoryInterface
{
    protected $model;

    public function __construct(Attendance $model)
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

    public function byCompany(int $companyId): Collection
    {
        return $this->model->byCompany($companyId)->get();
    }

    public function byLabour(int $labourId): Collection
    {
        return $this->model->byLabour($labourId)->get();
    }

    public function byDate(string $date): Collection
    {
        return $this->model->byDate($date)->get();
    }

    public function byDateRange(string $startDate, string $endDate): Collection
    {
        return $this->model->byDateRange($startDate, $endDate)->get();
    }

    public function present(): Collection
    {
        return $this->model->present()->get();
    }

    public function absent(): Collection
    {
        return $this->model->absent()->get();
    }

    public function withOvertime(): Collection
    {
        return $this->model->withOvertime()->get();
    }
}
