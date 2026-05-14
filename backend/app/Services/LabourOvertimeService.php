<?php

namespace App\Services;

use App\Services\Contracts\LabourOvertimeServiceInterface;
use App\Repositories\Contracts\LabourOvertimeRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class LabourOvertimeService implements LabourOvertimeServiceInterface
{
    protected $LabourOvertimeRepository;

    public function __construct(LabourOvertimeRepositoryInterface $LabourOvertimeRepository)
    {
        $this->LabourOvertimeRepository = $LabourOvertimeRepository;
    }

    public function getAll(): Collection
    {
        return $this->LabourOvertimeRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->LabourOvertimeRepository->all()->toQuery(); // Convert to query builder

        foreach ($conditions as $field => $value) {
            $query = $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->LabourOvertimeRepository->find($id);
    }

    public function create(array $data)
    {
        // Handle attendance_id: if null, remove it from data so it's not included in insert
        if (!isset($data['attendance_id']) || $data['attendance_id'] === null) {
            unset($data['attendance_id']);
        }

        // Set default values for optional fields
        if (!isset($data['overtime_multiplier'])) {
            $data['overtime_multiplier'] = 1.5;
        }
        if (!isset($data['overtime_type'])) {
            $data['overtime_type'] = 'regular';
        }
        if (!isset($data['status'])) {
            $data['status'] = 'pending';
        }

        return $this->LabourOvertimeRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->LabourOvertimeRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->LabourOvertimeRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->LabourOvertimeRepository->findWhere($conditions);
    }
}
