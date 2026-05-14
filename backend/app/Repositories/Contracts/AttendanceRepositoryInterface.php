<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AttendanceRepositoryInterface
{
    public function all(): Collection;
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions): Collection;
    public function findOneWhere(array $conditions);
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function whereHas(string $relation, callable $callback);
    public function with(array $relations);
    public function byCompany(int $companyId): Collection;
    public function byLabour(int $labourId): Collection;
    public function byDate(string $date): Collection;
    public function byDateRange(string $startDate, string $endDate): Collection;
    public function present(): Collection;
    public function absent(): Collection;
    public function withOvertime(): Collection;
}
