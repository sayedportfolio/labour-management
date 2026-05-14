<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;

class AuditLogObserver
{
    public function created(AuditLog $log): void
    {
        // Audit logs don't need further auditing to avoid recursion
        // This observer is mainly for potential cleanup or archiving logic
    }

    public function updated(AuditLog $log): void
    {
        // Prevent recursive logging
    }

    public function deleted(AuditLog $log): void
    {
        // Log the deletion of audit logs (meta-auditing)
        DB::table('audit_logs')->insert([
            'model_type' => AuditLog::class,
            'model_id' => $log->id ?? 0,
            'event' => 'deleted',
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => 'deleted',
            'module' => 'audit_logs',
            'description' => 'Audit log entry deleted',
            'old_values' => json_encode($log->getOriginal()),
            'new_values' => json_encode([]),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
