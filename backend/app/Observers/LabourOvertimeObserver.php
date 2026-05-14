<?php

namespace App\Observers;

use App\Models\LabourOvertime;
use Illuminate\Support\Facades\DB;

class LabourOvertimeObserver
{
    public function created(LabourOvertime $overtime): void
    {
        $this->logActivity('created', $overtime, 'Overtime record created: ' . $overtime->overtime_hours . ' hours');
    }

    public function updated(LabourOvertime $overtime): void
    {
        if ($overtime->wasChanged('status')) {
            $status = $overtime->status;
            $this->logActivity('updated', $overtime, "Overtime status changed to: {$status}");
        } elseif ($overtime->wasChanged('approved_by')) {
            $this->logActivity('updated', $overtime, 'Overtime approved');
        } else {
            $this->logActivity('updated', $overtime, 'Overtime record updated');
        }
    }

    public function deleted(LabourOvertime $overtime): void
    {
        $this->logActivity('deleted', $overtime, 'Overtime record deleted: ' . $overtime->overtime_hours . ' hours');
    }

    private function logActivity(string $event, LabourOvertime $overtime, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => LabourOvertime::class,
            'model_id' => $overtime->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'labour_overtimes',
            'description' => $description,
            'old_values' => json_encode($overtime->getOriginal()),
            'new_values' => json_encode($overtime->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
