<?php

namespace App\Observers;

use App\Models\LabourAdvance;
use Illuminate\Support\Facades\DB;

class LabourAdvanceObserver
{
    public function created(LabourAdvance $advance): void
    {
        $this->logActivity('created', $advance, 'Labour advance created: ₹' . number_format($advance->advance_amount, 2));
    }

    public function updated(LabourAdvance $advance): void
    {
        if ($advance->wasChanged('status')) {
            $status = $advance->status;
            $this->logActivity('updated', $advance, "Advance status changed to: {$status}");
        } elseif ($advance->wasChanged('remaining_balance')) {
            $this->logActivity('updated', $advance, 'Advance balance updated');
        } else {
            $this->logActivity('updated', $advance, 'Advance record updated');
        }
    }

    public function deleted(LabourAdvance $advance): void
    {
        $this->logActivity('deleted', $advance, 'Labour advance deleted: ₹' . number_format($advance->advance_amount, 2));
    }

    private function logActivity(string $event, LabourAdvance $advance, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => LabourAdvance::class,
            'model_id' => $advance->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'labour_advances',
            'description' => $description,
            'old_values' => json_encode($advance->getOriginal()),
            'new_values' => json_encode($advance->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
