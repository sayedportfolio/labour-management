<?php

namespace App\Observers;

use App\Models\PaymentCredential;
use Illuminate\Support\Facades\DB;

class PaymentCredentialObserver
{
    public function created(PaymentCredential $credential): void
    {
        $this->logActivity('created', $credential, 'Payment credential added for ' . ucfirst($credential->gateway_name));
    }

    public function updated(PaymentCredential $credential): void
    {
        if ($credential->wasChanged('is_active')) {
            $action = $credential->is_active ? 'activated' : 'deactivated';
            $this->logActivity('updated', $credential, "Payment credential {$action}");
        } elseif ($credential->wasChanged('is_test_mode')) {
            $mode = $credential->is_test_mode ? 'test' : 'production';
            $this->logActivity('updated', $credential, "Payment credential switched to {$mode} mode");
        } elseif ($credential->wasChanged('last_used_at')) {
            $this->logActivity('updated', $credential, 'Payment credential used for transaction');
        } else {
            $this->logActivity('updated', $credential, 'Payment credential updated');
        }
    }

    public function deleted(PaymentCredential $credential): void
    {
        $this->logActivity('deleted', $credential, 'Payment credential deleted: ' . ucfirst($credential->gateway_name));
    }

    private function logActivity(string $event, PaymentCredential $credential, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => PaymentCredential::class,
            'model_id' => $credential->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'payment_credentials',
            'description' => $description,
            'old_values' => json_encode($credential->getOriginal()),
            'new_values' => json_encode($credential->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
