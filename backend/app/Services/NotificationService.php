<?php

namespace App\Services;

use App\Services\Contracts\NotificationServiceInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Models\Notification;
use App\Models\Labour;
use App\Models\Company;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;

class NotificationService implements NotificationServiceInterface
{
    protected $NotificationRepository;

    public function __construct(NotificationRepositoryInterface $NotificationRepository)
    {
        $this->NotificationRepository = $NotificationRepository;
    }

    public function getAll(): Collection
    {
        return $this->NotificationRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Notification::query()->orderByDesc('id')->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->NotificationRepository->find($id);
    }

    public function create(array $data)
    {
        return $this->NotificationRepository->create($data);
    }

    public function update($id, array $data)
    {
        return $this->NotificationRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        return $this->NotificationRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        return $this->NotificationRepository->findWhere($conditions);
    }

    public function notifySalaryPayment(array $salaryData): Notification
    {
        $recipientId = $salaryData['labour_user_id'] ?? $this->getLabourUserId($salaryData['labour_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for salary payment notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => 'salary_payment',
            'recipient_id' => $recipientId,
            'sender_id' => $salaryData['sender_id'] ?? null,
            'subject' => 'Salary Payment Processed',
            'message' => 'Your salary of Rs. ' . number_format((float) ($salaryData['net_salary'] ?? 0), 2) . ' for ' . ($salaryData['month'] ?? 'this month') . ' has been processed.',
            'data' => [
                'company_id' => $salaryData['company_id'] ?? null,
                'salary_id' => $salaryData['salary_id'] ?? null,
                'amount' => $salaryData['net_salary'] ?? null,
                'month' => $salaryData['month'] ?? null,
                'transaction_id' => $salaryData['transaction_id'] ?? null,
                'labour_id' => $salaryData['labour_id'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Salary payment notification created', [
            'notification_id' => $notification->id,
            'labour_id' => $salaryData['labour_id'] ?? null,
        ]);

        return $notification;
    }

    public function notifyAdvanceRequest(array $advanceData): Notification
    {
        $recipientId = $advanceData['admin_user_id'] ?? $this->getCompanyAdminUserId($advanceData['company_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for advance request notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => 'advance_request',
            'recipient_id' => $recipientId,
            'sender_id' => $advanceData['sender_id'] ?? null,
            'subject' => 'New Advance Request',
            'message' => 'A labour has requested an advance of Rs. ' . number_format((float) ($advanceData['amount'] ?? 0), 2),
            'data' => [
                'company_id' => $advanceData['company_id'] ?? null,
                'advance_id' => $advanceData['advance_id'] ?? null,
                'amount' => $advanceData['amount'] ?? null,
                'purpose' => $advanceData['purpose'] ?? null,
                'labour_id' => $advanceData['labour_id'] ?? null,
                'labour_name' => $advanceData['labour_name'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Advance request notification created', [
            'notification_id' => $notification->id,
            'labour_id' => $advanceData['labour_id'] ?? null,
            'amount' => $advanceData['amount'] ?? null,
        ]);

        return $notification;
    }

    public function notifyAdvanceApproval(array $advanceData): Notification
    {
        $isApproved = ($advanceData['status'] ?? null) === 'approved';
        $recipientId = $advanceData['labour_user_id'] ?? $this->getLabourUserId($advanceData['labour_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for advance approval notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => $isApproved ? 'advance_approved' : 'advance_rejected',
            'recipient_id' => $recipientId,
            'sender_id' => $advanceData['sender_id'] ?? null,
            'subject' => $isApproved ? 'Advance Approved' : 'Advance Rejected',
            'message' => $isApproved
                ? 'Your advance request has been approved.'
                : 'Your advance request has been rejected.',
            'data' => [
                'company_id' => $advanceData['company_id'] ?? null,
                'advance_id' => $advanceData['advance_id'] ?? null,
                'amount' => $advanceData['amount'] ?? null,
                'status' => $advanceData['status'] ?? null,
                'reason' => $advanceData['reason'] ?? null,
                'labour_id' => $advanceData['labour_id'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Advance approval notification created', [
            'notification_id' => $notification->id,
            'labour_id' => $advanceData['labour_id'] ?? null,
            'status' => $advanceData['status'] ?? null,
        ]);

        return $notification;
    }

    public function notifyLeaveRequest(array $leaveData): Notification
    {
        $recipientId = $leaveData['admin_user_id'] ?? $this->getCompanyAdminUserId($leaveData['company_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for leave request notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => 'leave_request',
            'recipient_id' => $recipientId,
            'sender_id' => $leaveData['sender_id'] ?? null,
            'subject' => 'New Leave Request',
            'message' => 'A new leave request was submitted.',
            'data' => [
                'company_id' => $leaveData['company_id'] ?? null,
                'leave_request_id' => $leaveData['leave_request_id'] ?? null,
                'leave_type' => $leaveData['leave_type'] ?? null,
                'total_days' => $leaveData['total_days'] ?? null,
                'start_date' => $leaveData['start_date'] ?? null,
                'end_date' => $leaveData['end_date'] ?? null,
                'labour_id' => $leaveData['labour_id'] ?? null,
                'labour_name' => $leaveData['labour_name'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Leave request notification created', [
            'notification_id' => $notification->id,
            'labour_id' => $leaveData['labour_id'] ?? null,
        ]);

        return $notification;
    }

    public function notifyLeaveStatus(array $leaveData): Notification
    {
        $isApproved = ($leaveData['status'] ?? null) === 'approved';
        $recipientId = $leaveData['labour_user_id'] ?? $this->getLabourUserId($leaveData['labour_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for leave status notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => $isApproved ? 'leave_approved' : 'leave_rejected',
            'recipient_id' => $recipientId,
            'sender_id' => $leaveData['sender_id'] ?? null,
            'subject' => $isApproved ? 'Leave Approved' : 'Leave Rejected',
            'message' => $isApproved
                ? 'Your leave request has been approved.'
                : 'Your leave request has been rejected.',
            'data' => [
                'company_id' => $leaveData['company_id'] ?? null,
                'leave_request_id' => $leaveData['leave_request_id'] ?? null,
                'leave_type' => $leaveData['leave_type'] ?? null,
                'total_days' => $leaveData['total_days'] ?? null,
                'status' => $leaveData['status'] ?? null,
                'reason' => $leaveData['reason'] ?? null,
                'labour_id' => $leaveData['labour_id'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Leave status notification created', [
            'notification_id' => $notification->id,
            'labour_id' => $leaveData['labour_id'] ?? null,
            'status' => $leaveData['status'] ?? null,
        ]);

        return $notification;
    }

    public function notifySubscriptionExpiry(array $subscriptionData): Notification
    {
        $recipientId = $subscriptionData['admin_user_id'] ?? $this->getCompanyAdminUserId($subscriptionData['company_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for subscription expiry notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => 'subscription_expiry',
            'recipient_id' => $recipientId,
            'sender_id' => $subscriptionData['sender_id'] ?? null,
            'subject' => 'Subscription Expiring Soon',
            'message' => 'Your subscription will expire soon. Please renew to continue service.',
            'data' => [
                'company_id' => $subscriptionData['company_id'] ?? null,
                'subscription_id' => $subscriptionData['subscription_id'] ?? null,
                'plan_name' => $subscriptionData['plan_name'] ?? null,
                'expiry_date' => $subscriptionData['expiry_date'] ?? null,
                'days_remaining' => $subscriptionData['days_remaining'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'high',
            'channel' => 'in_app',
        ]);

        Log::info('Subscription expiry notification created', [
            'notification_id' => $notification->id,
            'company_id' => $subscriptionData['company_id'] ?? null,
        ]);

        return $notification;
    }

    public function notifyTrialEnding(array $subscriptionData): Notification
    {
        $recipientId = $subscriptionData['admin_user_id'] ?? $this->getCompanyAdminUserId($subscriptionData['company_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for trial ending notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => 'trial_ending',
            'recipient_id' => $recipientId,
            'sender_id' => $subscriptionData['sender_id'] ?? null,
            'subject' => 'Trial Period Ending',
            'message' => 'Your trial period will end soon. Subscribe to continue using the service.',
            'data' => [
                'company_id' => $subscriptionData['company_id'] ?? null,
                'subscription_id' => $subscriptionData['subscription_id'] ?? null,
                'trial_end_date' => $subscriptionData['trial_end_date'] ?? null,
                'days_remaining' => $subscriptionData['days_remaining'] ?? null,
            ],
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => 'high',
            'channel' => 'in_app',
        ]);

        Log::info('Trial ending notification created', [
            'notification_id' => $notification->id,
            'company_id' => $subscriptionData['company_id'] ?? null,
        ]);

        return $notification;
    }

    public function notifyAttendanceAlert(array $alertData): Notification
    {
        $recipientId = $alertData['user_id'] ?? $this->getLabourUserId($alertData['labour_id'] ?? null);
        if (!$recipientId) {
            throw new \InvalidArgumentException('Recipient user not found for attendance alert notification');
        }

        $notification = Notification::create([
            'type' => 'in_app',
            'event' => $alertData['event'] ?? 'attendance_alert',
            'recipient_id' => $recipientId,
            'sender_id' => $alertData['sender_id'] ?? null,
            'subject' => $alertData['title'] ?? 'Attendance Alert',
            'message' => $alertData['message'] ?? 'Attendance update available.',
            'data' => array_merge($alertData['data'] ?? [], [
                'company_id' => $alertData['company_id'] ?? null,
                'labour_id' => $alertData['labour_id'] ?? null,
            ]),
            'status' => 'sent',
            'sent_at' => now(),
            'priority' => $alertData['priority'] ?? 'normal',
            'channel' => 'in_app',
        ]);

        Log::info('Attendance alert notification created', [
            'notification_id' => $notification->id,
            'event' => $alertData['event'] ?? 'attendance_alert',
        ]);

        return $notification;
    }

    public function getUnreadCount(int $userId, string $userType): int
    {
        return Notification::where('recipient_id', $userId)
            ->whereIn('status', ['pending', 'sent'])
            ->count();
    }

    public function markAsRead(int $notificationId): bool
    {
        $notification = Notification::find($notificationId);
        if ($notification) {
            $notification->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);
            return true;
        }

        return false;
    }

    public function markAllAsRead(int $userId, string $userType): bool
    {
        return Notification::where('recipient_id', $userId)
            ->whereIn('status', ['pending', 'sent'])
            ->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]) > 0;
    }

    private function getLabourUserId(?int $labourId): ?int
    {
        if (!$labourId) {
            return null;
        }

        return Labour::find($labourId)?->user_id;
    }

    private function getCompanyAdminUserId(?int $companyId): ?int
    {
        if (!$companyId) {
            return null;
        }

        return Company::find($companyId)?->user_id;
    }
}
