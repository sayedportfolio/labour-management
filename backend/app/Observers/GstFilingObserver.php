<?php

namespace App\Observers;

use App\Models\GstFiling;
use Illuminate\Support\Facades\DB;

class GstFilingObserver
{
    public function created(GstFiling $filing): void
    {
        $this->logActivity('created', $filing, 'GST filing created for ' . $filing->gst_return_type);
    }

    public function updated(GstFiling $filing): void
    {
        if ($filing->wasChanged('filing_status')) {
            $status = $filing->filing_status;
            $description = "GST filing status changed to: {$status}";

            if ($status === 'filed' && $filing->filing_reference) {
                $description .= " (ARN: {$filing->filing_reference})";
            }

            $this->logActivity('updated', $filing, $description);
        } elseif ($filing->wasChanged('verified_at')) {
            $this->logActivity('updated', $filing, 'GST filing verified by government');
        } elseif ($filing->wasChanged('excel_file_path')) {
            $this->logActivity('updated', $filing, 'GST filing Excel exported');
        } else {
            $this->logActivity('updated', $filing, 'GST filing record updated');
        }
    }

    public function deleted(GstFiling $filing): void
    {
        $this->logActivity('deleted', $filing, 'GST filing deleted: ' . $filing->gst_return_type);
    }

    private function logActivity(string $event, GstFiling $filing, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => GstFiling::class,
            'model_id' => $filing->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'gst_filings',
            'description' => $description,
            'old_values' => json_encode($filing->getOriginal()),
            'new_values' => json_encode($filing->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
