<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface SalaryDeductionServiceInterface
{
    public function all(): Collection;
    public function find($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions): Collection;
    public function findOneWhere(array $conditions);
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function getByCompany(int $companyId, array $options = []);
    public function getActiveByCompany(int $companyId);
    public function getStatutoryByCompany(int $companyId);
    public function getMandatoryByCompany(int $companyId);
    public function createOrUpdate(array $data);
    public function toggleActive($id);
}
