<?php

namespace App\Observers;

use App\Models\PfEsiFiling;
use Illuminate\Support\Facades\DB;

class PfEsiFilingObserver
{
    public function created(PfEsiFiling $filing): void
    {
        $this->logActivity('created', $filing, 'PF/ESI filing created for ' . ucfirst($filing->compliance_type));
    }

    public function updated(PfEsiFiling $filing): void
    {
        if ($filing->wasChanged('filing_status')) {
            $status = $filing->filing_status;
            $description = "PF/ESI filing status changed to: {$status}";

            if ($status === 'filed' && $filing->filing_reference) {
                $refType = $filing->compliance_type === 'pf' ? 'TRRN' : 'Receipt';
                $description .= " ({$refType}: {$filing->filing_reference})";
            }

            $this->logActivity('updated', $filing, $description);
        } elseif ($filing->wasChanged('verified_at')) {
            $this->logActivity('updated', $filing, 'PF/ESI filing verified by government');
        } elseif ($filing->wasChanged('excel_file_path')) {
            $this->logActivity('updated', $filing, 'PF/ESI filing Excel exported');
        } else {
            $this->logActivity('updated', $filing, 'PF/ESI filing record updated');
        }
    }

    public function deleted(PfEsiFiling $filing): void
    {
        $this->logActivity('deleted', $filing, 'PF/ESI filing deleted: ' . ucfirst($filing->compliance_type));
    }

    private function logActivity(string $event, PfEsiFiling $filing, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => PfEsiFiling::class,
            'model_id' => $filing->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'pf_esi_filings',
            'description' => $description,
            'old_values' => json_encode($filing->getOriginal()),
            'new_values' => json_encode($filing->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
