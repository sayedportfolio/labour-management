<?php

namespace App\Observers;

use App\Models\Labour;
use Illuminate\Support\Facades\DB;

class LabourObserver
{
    public function created(Labour $labour): void
    {
        $this->logActivity('created', $labour, 'Labour profile created');
    }

    public function updated(Labour $labour): void
    {
        if ($labour->wasChanged('is_verified')) {
            $action = $labour->is_verified ? 'verified' : 'unverified';
            $this->logActivity('updated', $labour, "Labour profile {$action}");
        } elseif ($labour->wasChanged('is_active')) {
            $action = $labour->is_active ? 'activated' : 'deactivated';
            $this->logActivity('updated', $labour, "Labour account {$action}");
        } else {
            $this->logActivity('updated', $labour, 'Labour profile updated');
        }
    }

    public function deleted(Labour $labour): void
    {
        $this->logActivity('deleted', $labour, 'Labour profile deleted');
    }

    private function logActivity(string $event, Labour $labour, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => Labour::class,
            'model_id' => $labour->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'labours',
            'description' => $description,
            'old_values' => json_encode($labour->getOriginal()),
            'new_values' => json_encode($labour->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
