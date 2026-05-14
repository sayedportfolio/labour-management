<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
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
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'is_active' => $this->is_active,
            'email_verified' => $this->email_verified_at !== null,
            'last_login_at' => $this->last_login_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour_profile' => new LabourResource($this->whenLoaded('labourProfile')),

            // Computed fields
            'status' => $this->is_active ? 'active' : 'inactive',
            'profile_complete' => $this->isProfileComplete(),
        ];
    }

    /**
     * Check if user profile is complete
     */
    private function isProfileComplete(): bool
    {
        return !empty($this->name) &&
            !empty($this->email) &&
            !empty($this->phone) &&
            $this->email_verified_at !== null;
    }
}
