<?php

namespace App\Services;

use App\Services\Contracts\LabourAdvanceServiceInterface;
use App\Repositories\Contracts\LabourAdvanceRepositoryInterface;
use App\Models\LabourAdvance;
use App\Models\LabourAdvanceBalance;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class LabourAdvanceService implements LabourAdvanceServiceInterface
{
    protected $LabourAdvanceRepository;

    public function __construct(LabourAdvanceRepositoryInterface $LabourAdvanceRepository)
    {
        $this->LabourAdvanceRepository = $LabourAdvanceRepository;
    }

    public function getAll(): Collection
    {
        return $this->LabourAdvanceRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        $query = $this->LabourAdvanceRepository->all()->toQuery(); // Convert to query builder

        foreach ($conditions as $field => $value) {
            $query = $query->where($field, $value);
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->LabourAdvanceRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->LabourAdvanceRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->LabourAdvanceRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->LabourAdvanceRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        // Add business logic here if needed
        $query = $this->LabourAdvanceRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            $query = $query->where($field, $value);
        }

        return $query->get();
    }

    /**
     * Approve an advance request
     */
    public function approveAdvance(int $advanceId, int $approverId, array $notes = []): LabourAdvance
    {
        $advance = LabourAdvance::findOrFail($advanceId);

        if ($advance->status !== 'pending') {
            throw new \Exception('Only pending advance requests can be approved');
        }

        $advance->update([
            'status' => 'approved',
            'approved_by' => $approverId,
            'approved_at' => now(),
            'notes' => $notes['notes'] ?? null,
        ]);

        Log::info('Advance request approved', [
            'advance_id' => $advanceId,
            'approver_id' => $approverId,
            'labour_id' => $advance->labour_id,
            'amount' => $advance->advance_amount,
        ]);

        return $advance->fresh();
    }

    /**
     * Reject an advance request
     */
    public function rejectAdvance(int $advanceId, int $approverId, string $reason): LabourAdvance
    {
        $advance = LabourAdvance::findOrFail($advanceId);

        if ($advance->status !== 'pending') {
            throw new \Exception('Only pending advance requests can be rejected');
        }

        $advance->update([
            'status' => 'rejected',
            'notes' => 'Rejected: ' . $reason,
        ]);

        Log::info('Advance request rejected', [
            'advance_id' => $advanceId,
            'approver_id' => $approverId,
            'labour_id' => $advance->labour_id,
            'reason' => $reason,
        ]);

        return $advance->fresh();
    }

    /**
     * Get pending advance requests for a company
     */
    public function getPendingAdvances(int $companyId): Collection
    {
        return LabourAdvance::byCompany($companyId)
            ->pending()
            ->with(['labour.user'])
            ->orderBy('advance_date', 'desc')
            ->get();
    }

    /**
     * Get active (approved) advances for a labour
     */
    public function getActiveAdvances(int $labourId): Collection
    {
        return LabourAdvance::byLabour($labourId)
            ->approved()
            ->where('remaining_balance', '>', 0)
            ->orderBy('advance_date', 'desc')
            ->get();
    }

    /**
     * Calculate monthly balance for a labour
     */
    public function calculateMonthlyBalance(int $labourId, string $yearMonth): array
    {
        $labour = \App\Models\Labour::findOrFail($labourId);
        $companyId = $labour->current_employer_id;

        return LabourAdvanceBalance::calculateMonthlyBalance($companyId, $labourId, $yearMonth);
    }

    /**
     * Get advance statistics for a company
     */
    public function getAdvanceStatistics(int $companyId): array
    {
        $advances = LabourAdvance::byCompany($companyId)->get();

        $totalRequested = $advances->sum('advance_amount');
        $totalApproved = $advances->whereIn('status', ['approved', 'active', 'completed'])->sum('advance_amount');
        $totalPending = $advances->where('status', 'pending')->sum('advance_amount');
        $totalRejected = $advances->where('status', 'rejected')->sum('advance_amount');

        $activeAdvances = $advances->whereIn('status', ['approved', 'active']);
        $totalOutstanding = $activeAdvances->sum('remaining_balance');

        return [
            'total_requests' => $advances->count(),
            'total_requested_amount' => $totalRequested,
            'total_approved_amount' => $totalApproved,
            'total_pending_amount' => $totalPending,
            'total_rejected_amount' => $totalRejected,
            'total_outstanding_amount' => $totalOutstanding,
            'pending_count' => $advances->where('status', 'pending')->count(),
            'approved_count' => $advances->whereIn('status', ['approved', 'active'])->count(),
            'completed_count' => $advances->where('status', 'completed')->count(),
            'rejected_count' => $advances->where('status', 'rejected')->count(),
        ];
    }
}
