<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'leave_type' => $this->leave_type,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'total_days' => $this->total_days,
            'reason' => $this->reason,
            'status' => $this->status,
            'admin_notes' => $this->admin_notes,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'rejected_by' => $this->rejected_by,
            'rejected_at' => $this->rejected_at,
            'rejection_reason' => $this->rejection_reason,
            'is_paid_leave' => $this->is_paid_leave,
            'leave_balance_deducted' => $this->leave_balance_deducted,
            'unpaid_leave_days' => $this->unpaid_leave_days,
            'resumption_date' => $this->resumption_date,
            'resumption_notes' => $this->resumption_notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Labour information for frontend display
            'labour_name' => $this->whenLoaded('labour', function () {
                return $this->labour->first_name . ' ' . ($this->labour->last_name ?? '');
            }, ''),
            'labour_email' => $this->whenLoaded('labour', function () {
                return $this->labour->user->email ?? '';
            }, ''),

            // Relationships
            'company' => $this->whenLoaded('company'),
            'labour' => $this->whenLoaded('labour'),
            'approver' => $this->whenLoaded('approvedBy'),
            'rejector' => $this->whenLoaded('rejectedBy'),

            // Computed fields
            'leave_type_label' => $this->getLeaveTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'formatted_leave_balance' => $this->leave_balance_deducted ? number_format($this->leave_balance_deducted, 1) . ' days' : null,
            'formatted_unpaid_days' => $this->unpaid_leave_days ? number_format($this->unpaid_leave_days, 1) . ' days' : null,
            'is_approved' => $this->resource->isApproved(),
            'is_rejected' => $this->resource->isRejected(),
            'is_pending' => $this->resource->isPending(),
            'can_be_approved' => $this->canBeApproved(),
            'duration_display' => $this->getDurationDisplay(),
        ];
    }

    private function getLeaveTypeLabel(): string
    {
        return match ($this->leave_type) {
            'casual' => 'Casual Leave',
            'sick' => 'Sick Leave',
            'annual' => 'Annual Leave',
            'maternity' => 'Maternity Leave',
            'paternity' => 'Paternity Leave',
            'emergency' => 'Emergency Leave',
            'unpaid' => 'Unpaid Leave',
            default => ucfirst($this->leave_type ?? 'Unknown')
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending Approval',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status)
        };
    }



    private function canBeApproved(): bool
    {
        return $this->status === 'pending';
    }

    private function getDurationDisplay(): string
    {
        if (!$this->start_date || !$this->end_date) return '';

        if ($this->start_date->equalTo($this->end_date)) {
            return $this->start_date->format('M j, Y');
        }

        return $this->start_date->format('M j, Y') . ' - ' . $this->end_date->format('M j, Y');
    }
}
