<?php

namespace App\Services;

use App\Services\Contracts\LeaveRequestServiceInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Models\LeaveRequest;
use App\Models\Labour;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class LeaveRequestService implements LeaveRequestServiceInterface
{
    protected $leaveRequestRepository;

    // Default leave quotas per year
    const DEFAULT_LEAVE_QUOTAS = [
        'sick_leave' => 10,
        'casual_leave' => 12,
        'annual_leave' => 15,
        'maternity_leave' => 180,
        'paternity_leave' => 15,
        'emergency_leave' => 5,
        'unpaid_leave' => 30, // Maximum unpaid leaves allowed
    ];

    public function __construct(LeaveRequestRepositoryInterface $leaveRequestRepository)
    {
        $this->leaveRequestRepository = $leaveRequestRepository;
    }

    public function getAll(): Collection
    {
        return $this->leaveRequestRepository->all();
    }

    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return $this->leaveRequestRepository->getPaginated($perPage);
    }

    public function findById($id)
    {
        return $this->leaveRequestRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->leaveRequestRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->leaveRequestRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->leaveRequestRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        // Add business logic here if needed
        // Since repository doesn't have findWhere, we'll query the model directly
        return \App\Models\LeaveRequest::where($conditions)->first();
    }

    /**
     * Approve a leave request
     */
    public function approveRequest(int $requestId, int $approverId, array $notes = []): LeaveRequest
    {
        $leaveRequest = LeaveRequest::findOrFail($requestId);

        if ($leaveRequest->status !== 'pending') {
            throw new \Exception('Only pending leave requests can be approved');
        }

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
            'admin_notes' => $notes['notes'] ?? null,
        ]);

        Log::info('Leave request approved', [
            'request_id' => $requestId,
            'approver_id' => $approverId,
            'labour_id' => $leaveRequest->labour_id,
            'leave_type' => $leaveRequest->leave_type,
            'total_days' => $leaveRequest->total_days,
        ]);

        return $leaveRequest->fresh();
    }

    /**
     * Reject a leave request
     */
    public function rejectRequest(int $requestId, int $approverId, string $reason): LeaveRequest
    {
        $leaveRequest = LeaveRequest::findOrFail($requestId);

        if ($leaveRequest->status !== 'pending') {
            throw new \Exception('Only pending leave requests can be rejected');
        }

        $leaveRequest->update([
            'status' => 'rejected',
            'rejected_by' => $approverId,
            'rejected_at' => now(),
            'rejection_reason' => $reason,
        ]);

        Log::info('Leave request rejected', [
            'request_id' => $requestId,
            'approver_id' => $approverId,
            'labour_id' => $leaveRequest->labour_id,
            'reason' => $reason,
        ]);

        return $leaveRequest->fresh();
    }

    /**
     * Get leave balance for a labour for a specific year
     */
    public function getLeaveBalance(int $labourId, int $year = null): array
    {
        $year = $year ?? Carbon::now()->year;
        $labour = Labour::findOrFail($labourId);

        $balance = [];
        $usedLeaves = $this->getApprovedLeavesByType($labourId, $year);

        foreach (self::DEFAULT_LEAVE_QUOTAS as $leaveType => $quota) {
            $used = $usedLeaves[$leaveType] ?? 0;
            $balance[$leaveType] = [
                'type' => $leaveType,
                'quota' => $quota,
                'used' => $used,
                'available' => $quota - $used,
                'is_unlimited' => $leaveType === 'unpaid_leave',
            ];
        }

        return $balance;
    }

    /**
     * Get leave statistics for a company
     */
    public function getLeaveStatistics(int $companyId, int $year = null): array
    {
        $year = $year ?? Carbon::now()->year;
        $startDate = Carbon::createFromDate($year, 1, 1)->startOfYear();
        $endDate = Carbon::createFromDate($year, 12, 31)->endOfYear();

        $leaveRequests = LeaveRequest::byCompany($companyId)
            ->whereBetween('start_date', [$startDate, $endDate])
            ->get();

        $statistics = [
            'year' => $year,
            'total_requests' => $leaveRequests->count(),
            'pending' => $leaveRequests->where('status', 'pending')->count(),
            'approved' => $leaveRequests->where('status', 'approved')->count(),
            'rejected' => $leaveRequests->where('status', 'rejected')->count(),
            'by_type' => [],
            'total_days_requested' => $leaveRequests->sum('total_days'),
            'total_days_approved' => $leaveRequests->where('status', 'approved')->sum('total_days'),
        ];

        // Group by leave type
        $leaveTypes = ['sick_leave', 'casual_leave', 'annual_leave', 'maternity_leave', 'paternity_leave', 'emergency_leave', 'unpaid_leave'];
        foreach ($leaveTypes as $type) {
            $typeRequests = $leaveRequests->where('leave_type', $type);
            $statistics['by_type'][$type] = [
                'total' => $typeRequests->count(),
                'pending' => $typeRequests->where('status', 'pending')->count(),
                'approved' => $typeRequests->where('status', 'approved')->count(),
                'rejected' => $typeRequests->where('status', 'rejected')->count(),
                'total_days' => $typeRequests->sum('total_days'),
            ];
        }

        return $statistics;
    }

    /**
     * Get pending leave requests for a company
     */
    public function getPendingRequests(int $companyId): Collection
    {
        return LeaveRequest::byCompany($companyId)
            ->pending()
            ->with(['labour.user'])
            ->orderBy('start_date', 'asc')
            ->get();
    }

    /**
     * Get approved leave requests for a labour
     */
    public function getApprovedRequests(int $labourId, int $year = null): Collection
    {
        $year = $year ?? Carbon::now()->year;
        $startDate = Carbon::createFromDate($year, 1, 1)->startOfYear();
        $endDate = Carbon::createFromDate($year, 12, 31)->endOfYear();

        return LeaveRequest::byLabour($labourId)
            ->approved()
            ->whereBetween('start_date', [$startDate, $endDate])
            ->orderBy('start_date', 'desc')
            ->get();
    }

    /**
     * Helper: Get approved leaves grouped by type for a labour
     */
    private function getApprovedLeavesByType(int $labourId, int $year): array
    {
        $startDate = Carbon::createFromDate($year, 1, 1)->startOfYear();
        $endDate = Carbon::createFromDate($year, 12, 31)->endOfYear();

        $leaves = LeaveRequest::byLabour($labourId)
            ->approved()
            ->whereBetween('start_date', [$startDate, $endDate])
            ->get();

        $used = [];
        foreach ($leaves as $leave) {
            $type = $leave->leave_type;
            if (!isset($used[$type])) {
                $used[$type] = 0;
            }
            $used[$type] += $leave->total_days;
        }

        return $used;
    }
}
