<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface LabourServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function findOneWhere(array $conditions);
    public function findWhere(array $conditions);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function search(string $searchTerm);
    public function active();
    public function byCompany(int $companyId);
    public function verified();
    public function whereHas(string $relation, callable $callback);
    public function with(array $relations);
    public function getLabourProfileWithAllData(int $labourId, int $companyId): ?array;
}
