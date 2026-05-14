<?php

namespace App\Services;

use App\Repositories\Contracts\SalaryAllowanceRepositoryInterface;
use App\Services\Contracts\SalaryAllowanceServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SalaryAllowanceService implements SalaryAllowanceServiceInterface
{
    protected $salaryAllowanceRepository;

    public function __construct(SalaryAllowanceRepositoryInterface $salaryAllowanceRepository)
    {
        $this->salaryAllowanceRepository = $salaryAllowanceRepository;
    }

    public function all(): Collection
    {
        return $this->salaryAllowanceRepository->all();
    }

    public function find($id)
    {
        return $this->salaryAllowanceRepository->find($id);
    }

    public function create(array $data)
    {
        // Ensure sort_order is set
        if (!isset($data['sort_order'])) {
            $lastSortOrder = $this->salaryAllowanceRepository
                ->getByCompany($data['company_id'])
                ->max('sort_order');
            $data['sort_order'] = $lastSortOrder + 1;
        }

        return $this->salaryAllowanceRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->salaryAllowanceRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->salaryAllowanceRepository->delete($id);
    }

    public function findWhere(array $conditions): Collection
    {
        return $this->salaryAllowanceRepository->findWhere($conditions);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->salaryAllowanceRepository->findOneWhere($conditions);
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->salaryAllowanceRepository->getPaginated($perPage, $conditions);
    }

    public function getByCompany(int $companyId, array $options = [])
    {
        return $this->salaryAllowanceRepository->getByCompany($companyId, $options);
    }

    public function getActiveByCompany(int $companyId)
    {
        return $this->salaryAllowanceRepository->getActiveByCompany($companyId);
    }

    public function createOrUpdate(array $data)
    {
        if (isset($data['id']) && $data['id']) {
            return $this->update($data['id'], $data);
        }
        return $this->create($data);
    }

    public function toggleActive($id)
    {
        $item = $this->find($id);
        if ($item) {
            $item->update(['is_active' => !$item->is_active]);
            return $item;
        }
        return null;
    }
}
