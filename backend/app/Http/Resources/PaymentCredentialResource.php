<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentCredentialResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $credentials = null;

        // Only expose credentials for super_admin users
        if ($request->user() && $request->user()->hasRole('super_admin')) {
            $credentials = $this->credentials;
        }

        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'gateway_name' => $this->gateway_name,
            'gateway_type' => $this->gateway_type,
            'credentials' => $credentials,
            'is_active' => $this->is_active,
            'is_test_mode' => $this->is_test_mode,
            'last_used_at' => $this->last_used_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),

            // Computed fields (credentials are encrypted, so we don't expose them)
            'gateway_display_name' => $this->getGatewayDisplayName(),
            'status' => $this->getStatus(),
            'environment' => $this->is_test_mode ? 'Test/Sandbox' : 'Production',
            'is_production_ready' => $this->isProductionReady(),
            'last_used_display' => $this->last_used_at ? $this->last_used_at->diffForHumans() : 'Never used',
        ];
    }

    private function getGatewayDisplayName(): string
    {
        return match ($this->gateway_name) {
            'razorpay' => 'Razorpay',
            'stripe' => 'Stripe',
            'paypal' => 'PayPal',
            'paytm' => 'Paytm',
            'phonepe' => 'PhonePe',
            'gpay' => 'Google Pay',
            default => ucfirst($this->gateway_name)
        };
    }

    private function getStatus(): string
    {
        if (!$this->is_active) return 'Inactive';

        return $this->is_test_mode ? 'Test Mode' : 'Active';
    }

    private function isProductionReady(): bool
    {
        return $this->is_active && !$this->is_test_mode;
    }
}
