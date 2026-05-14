<?php

namespace App\Services;

use App\Repositories\Contracts\SalaryDeductionRepositoryInterface;
use App\Services\Contracts\SalaryDeductionServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SalaryDeductionService implements SalaryDeductionServiceInterface
{
    protected $salaryDeductionRepository;

    public function __construct(SalaryDeductionRepositoryInterface $salaryDeductionRepository)
    {
        $this->salaryDeductionRepository = $salaryDeductionRepository;
    }

    public function all(): Collection
    {
        return $this->salaryDeductionRepository->all();
    }

    public function find($id)
    {
        return $this->salaryDeductionRepository->find($id);
    }

    public function create(array $data)
    {
        // Ensure sort_order is set
        if (!isset($data['sort_order'])) {
            $lastSortOrder = $this->salaryDeductionRepository
                ->getByCompany($data['company_id'])
                ->max('sort_order');
            $data['sort_order'] = $lastSortOrder + 1;
        }

        return $this->salaryDeductionRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->salaryDeductionRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->salaryDeductionRepository->delete($id);
    }

    public function findWhere(array $conditions): Collection
    {
        return $this->salaryDeductionRepository->findWhere($conditions);
    }

    public function findOneWhere(array $conditions)
    {
        return $this->salaryDeductionRepository->findOneWhere($conditions);
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        return $this->salaryDeductionRepository->getPaginated($perPage, $conditions);
    }

    public function getByCompany(int $companyId, array $options = [])
    {
        return $this->salaryDeductionRepository->getByCompany($companyId, $options);
    }

    public function getActiveByCompany(int $companyId)
    {
        return $this->salaryDeductionRepository->getActiveByCompany($companyId);
    }

    public function getStatutoryByCompany(int $companyId)
    {
        return $this->salaryDeductionRepository->getStatutoryByCompany($companyId);
    }

    public function getMandatoryByCompany(int $companyId)
    {
        return $this->salaryDeductionRepository->getMandatoryByCompany($companyId);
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
