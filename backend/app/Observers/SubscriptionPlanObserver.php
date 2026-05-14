<?php

namespace App\Observers;

use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\DB;

class SubscriptionPlanObserver
{
    public function created(SubscriptionPlan $plan): void
    {
        $this->logActivity('created', $plan, 'Subscription plan created: ' . $plan->name);
    }

    public function updated(SubscriptionPlan $plan): void
    {
        if ($plan->wasChanged('is_active')) {
            $action = $plan->is_active ? 'activated' : 'deactivated';
            $this->logActivity('updated', $plan, "Subscription plan {$action}: {$plan->name}");
        } elseif ($plan->wasChanged('is_popular')) {
            $action = $plan->is_popular ? 'marked as popular' : 'unmarked as popular';
            $this->logActivity('updated', $plan, "Subscription plan {$action}: {$plan->name}");
        } else {
            $this->logActivity('updated', $plan, 'Subscription plan updated: ' . $plan->name);
        }
    }

    public function deleted(SubscriptionPlan $plan): void
    {
        $this->logActivity('deleted', $plan, 'Subscription plan deleted: ' . $plan->name);
    }

    private function logActivity(string $event, SubscriptionPlan $plan, string $description): void
    {
        DB::table('audit_logs')->insert([
            'model_type' => SubscriptionPlan::class,
            'model_id' => $plan->id,
            'event' => $event,
            'user_id' => auth()->id(),
            'user_type' => 'user',
            'action' => $event,
            'module' => 'subscription_plans',
            'description' => $description,
            'old_values' => json_encode($plan->getOriginal()),
            'new_values' => json_encode($plan->getAttributes()),
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'created_at' => now(),
        ]);
    }
}
