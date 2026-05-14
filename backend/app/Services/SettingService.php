<?php

namespace App\Services;

use App\Services\Contracts\SettingServiceInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class SettingService implements SettingServiceInterface
{
    protected $SettingRepository;

    public function __construct(SettingRepositoryInterface $SettingRepository)
    {
        $this->SettingRepository = $SettingRepository;
    }

    public function getAll(): Collection
    {
        return $this->SettingRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\Setting::query();

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->SettingRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->SettingRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->SettingRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->SettingRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->SettingRepository->findWhere($conditions);
    }
}
