<?php

namespace App\Observers;

use App\Models\LeaveRequest;
use Illuminate\Support\Facades\DB;

class LeaveRequestObserver
{
    public function created(LeaveRequest $leave): void
    {
        $this->logActivity('created', $leave, 'Leave request created: ' . ucfirst($leave->leave_type));
    }

    public function updated(LeaveRequest $leave): void
    {
        if ($leave->wasChanged('status')) {
            $status = $leave->status;
            $description = "Leave request {$status}";

            if ($status === 'approved' && $leave->approved_by) {
                $description .= " by approver";
            } elseif ($status === 'rejected' && $leave->rejected_by) {
                $description .= " by approver";
            }

            $this->logActivity('updated', $leave, $description);
        } elseif ($leave->wasChanged('approved_by')) {
            $this->logActivity('updated', $leave, 'Leave request approved');
        } elseif ($leave->wasChanged('rejected_by')) {
            $this->logActivity('updated', $leave, 'Leave request rejected');
        } else {
            $this->logActivity('updated', $leave, 'Leave request updated');
        }
    }

    public function deleted(LeaveRequest $leave): void
    {
        $this->logActivity('deleted', $leave, 'Leave request deleted: ' . ucfirst($leave->leave_type));
    }

    private function logActivity(string $event, LeaveRequest $leave, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => LeaveRequest::class,
            'model_id' => $leave->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'leave_requests',
            'description' => $description,
            'old_values' => json_encode($leave->getOriginal()),
            'new_values' => json_encode($leave->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
