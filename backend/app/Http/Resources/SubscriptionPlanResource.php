<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubscriptionPlanResource extends JsonResource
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
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'price' => $this->price,
            'currency' => $this->currency,
            'billing_cycle' => $this->billing_cycle,
            'billing_cycle_label' => $this->getBillingCycleLabel(),
            'max_labours' => $this->max_labours,
            'trial_days' => $this->trial_days,
            'is_popular' => $this->is_popular,
            'is_active' => $this->is_active,
            'sort_order' => $this->sort_order,
            'features' => $this->features,
            'formatted_features' => $this->when(
                $request->has('include_formatted_features'),
                fn() => app(\App\Services\Contracts\SubscriptionPlanServiceInterface::class)->getFormattedFeatures($this->resource)
            ),
            'formatted_price' => $this->getFormattedPrice(),
            'trial_available' => $this->trial_days > 0,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
