<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface AttendanceServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);
    public function findOneWhere(array $conditions);
    public function byCompany(int $companyId);
    public function byLabour(int $labourId);
    public function byDate(string $date);
    public function byDateRange(string $startDate, string $endDate);
    public function present();
    public function absent();
    public function withOvertime();
    public function whereHas(string $relation, callable $callback);
    public function with(array $relations);
    public function bulkMarkAttendance(int $companyId, string $attendanceDate, array $attendanceData): array;
    public function getAttendanceSummary(int $companyId, string $date): array;
    public function markIndividualAttendance(int $companyId, int $labourId, string $attendanceDate, array $attendanceData): mixed;
    public function bulkMarkMonthlyAttendance(int $companyId, string $yearMonth, array $labourAttendanceData): array;
    public function markIndividualMonthlyAttendance(int $companyId, int $labourId, string $yearMonth, array $attendancePattern): array;
    public function getMonthlyAttendanceSummary(int $companyId, string $yearMonth): array;
}
