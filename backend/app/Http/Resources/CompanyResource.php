<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'industry' => $this->industry,
            'gst_number' => $this->gst_number,
            'pan_number' => $this->pan_number,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'contact_person' => $this->contact_person,
            'contact_person_phone' => $this->contact_person_phone,
            'is_active' => $this->is_active,
            'subscription_expires_at' => $this->subscription_expires_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'subscription' => new CompanySubscriptionResource($this->whenLoaded('subscription')),
            'documents' => CompanyDocumentResource::collection($this->whenLoaded('documents')),

            // Computed fields
            'status' => $this->is_active ? 'active' : 'inactive',
            'subscription_status' => $this->getSubscriptionStatus(),
            'document_count' => $this->whenLoaded('documents', fn() => $this->documents->count()),

            // Statistics for profile display
            'total_labours' => 0, // Will be calculated separately if needed
            'active_projects' => 0, // Will be calculated separately if needed
            'compliance_score' => $this->calculateComplianceScore(),
        ];
    }

    private function getSubscriptionStatus(): string
    {
        if (!$this->subscription_expires_at) return 'no_subscription';

        return $this->subscription_expires_at->isFuture() ? 'active' : 'expired';
    }

    private function calculateComplianceScore(): int
    {
        $score = 0;
        $totalChecks = 0;

        // Check if GST number is provided and valid
        $totalChecks++;
        if ($this->gst_number && strlen($this->gst_number) === 15) {
            $score += 25;
        }

        // Check if PAN number is provided and valid
        $totalChecks++;
        if ($this->pan_number && strlen($this->pan_number) === 10) {
            $score += 25;
        }

        // Check if address is complete
        $totalChecks++;
        if ($this->address && $this->city && $this->state && $this->pincode) {
            $score += 25;
        }

        // Check if contact person details are provided
        $totalChecks++;
        if ($this->contact_person && $this->contact_person_phone) {
            $score += 25;
        }

        return $totalChecks > 0 ? min(100, round(($score / ($totalChecks * 25)) * 100)) : 0;
    }
}
