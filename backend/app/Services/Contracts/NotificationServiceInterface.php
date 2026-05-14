<?php

namespace App\Services\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface NotificationServiceInterface
{
    public function getAll(): Collection;
    public function getPaginated(int $perPage = 15): LengthAwarePaginator;
    public function findById($id);
    public function create(array $data);
    public function update($id, array $data);
    public function delete($id): bool;
    public function findWhere(array $conditions);

    // Notification generation methods
    public function notifySalaryPayment(array $salaryData): \App\Models\Notification;
    public function notifyAdvanceRequest(array $advanceData): \App\Models\Notification;
    public function notifyAdvanceApproval(array $advanceData): \App\Models\Notification;
    public function notifyLeaveRequest(array $leaveData): \App\Models\Notification;
    public function notifyLeaveStatus(array $leaveData): \App\Models\Notification;
    public function notifySubscriptionExpiry(array $subscriptionData): \App\Models\Notification;
    public function notifyTrialEnding(array $subscriptionData): \App\Models\Notification;
    public function notifyAttendanceAlert(array $alertData): \App\Models\Notification;

    // Bulk operations
    public function getUnreadCount(int $userId, string $userType): int;
    public function markAsRead(int $notificationId): bool;
    public function markAllAsRead(int $userId, string $userType): bool;
}
