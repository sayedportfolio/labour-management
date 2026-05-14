<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanySubscriptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'subscription_plan_id' => $this->subscription_plan_id,
            'status' => $this->status,
            'trial_ends_at' => $this->trial_ends_at,
            'current_period_start' => $this->current_period_start,
            'current_period_end' => $this->current_period_end,
            'ends_at' => $this->ends_at,
            'current_labour_count' => $this->current_labour_count,
            'max_labour_limit' => $this->max_labour_limit,
            'auto_renew' => $this->auto_renew,
            'payment_method' => $this->payment_method,
            'features_used' => $this->features_used,
            'cancellation_reason' => $this->cancellation_reason,
            'cancelled_at' => $this->cancelled_at,
            'is_active' => $this->isActive(),
            'is_trial' => $this->onTrial(),
            'is_cancelled' => $this->isCancelled(),
            'is_expired' => $this->isExpired(),
            'can_add_labour' => $this->canAddLabour(),
            'remaining_labour_slots' => $this->getRemainingLabourSlots(),
            'days_remaining' => $this->current_period_end ? now()->diffInDays($this->current_period_end, false) : null,
            'company' => $this->whenLoaded('company', function () {
                return [
                    'id' => $this->company->id,
                    'name' => $this->company->name,
                    'email' => $this->company->email,
                ];
            }),
            'subscription_plan' => $this->whenLoaded('subscriptionPlan', function () {
                return [
                    'id' => $this->subscriptionPlan->id,
                    'name' => $this->subscriptionPlan->name,
                    'slug' => $this->subscriptionPlan->slug,
                    'price' => $this->subscriptionPlan->price,
                    'currency' => $this->subscriptionPlan->currency,
                    'billing_cycle' => $this->subscriptionPlan->billing_cycle,
                    'max_labours' => $this->subscriptionPlan->max_labours,
                    'features' => $this->subscriptionPlan->features,
                ];
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
