<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface JobApplicationServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);

    // Application workflow methods
    public function approveApplication(int $applicationId, int $approverId, array $notes = []): \App\Models\JobApplication;
    public function rejectApplication(int $applicationId, int $approverId, string $reason): \App\Models\JobApplication;
    public function shortlistApplication(int $applicationId, int $approverId): \App\Models\JobApplication;
    public function scheduleInterview(int $applicationId, array $interviewData): \App\Models\JobApplication;
    public function extendOffer(int $applicationId, array $offerData): \App\Models\JobApplication;

    // Statistics
    public function getApplicationStatistics(int $companyId, int $jobPostId = null): array;
    public function getPendingApplications(int $companyId): Collection;
}
