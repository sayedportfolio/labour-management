<?php

namespace App\Observers;

use App\Models\CompanySubscription;
use Illuminate\Support\Facades\DB;

class CompanySubscriptionObserver
{
    public function created(CompanySubscription $subscription): void
    {
        $this->logActivity('created', $subscription, 'Company subscription created');
    }

    public function updated(CompanySubscription $subscription): void
    {
        if ($subscription->wasChanged('status')) {
            $status = $subscription->status;
            $this->logActivity('updated', $subscription, "Subscription status changed to: {$status}");
        } elseif ($subscription->wasChanged('ends_at')) {
            $this->logActivity('updated', $subscription, 'Subscription end date updated');
        } elseif ($subscription->wasChanged('cancelled_at')) {
            $this->logActivity('updated', $subscription, 'Subscription cancelled');
        } else {
            $this->logActivity('updated', $subscription, 'Subscription updated');
        }
    }

    public function deleted(CompanySubscription $subscription): void
    {
        $this->logActivity('deleted', $subscription, 'Company subscription deleted');
    }

    private function logActivity(string $event, CompanySubscription $subscription, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => CompanySubscription::class,
            'model_id' => $subscription->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'company_subscriptions',
            'description' => $description,
            'old_values' => json_encode($subscription->getOriginal()),
            'new_values' => json_encode($subscription->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
