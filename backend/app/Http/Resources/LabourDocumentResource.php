<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabourDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'labour_id' => $this->labour_id,
            'company_id' => $this->company_id,
            'document_type' => $this->document_type,
            'document_number' => $this->document_number,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'mime_type' => $this->mime_type,
            'issue_date' => $this->issue_date,
            'expiry_date' => $this->expiry_date,
            'status' => $this->status,
            'is_verified' => $this->is_verified,
            'verification_notes' => $this->verification_notes,
            'uploaded_by' => $this->uploaded_by,
            'verified_by' => $this->verified_by,
            'verified_at' => $this->verified_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'labour' => new LabourResource($this->whenLoaded('labour')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'uploadedBy' => new UserResource($this->whenLoaded('uploadedBy')),
            'verifiedBy' => new UserResource($this->whenLoaded('verifiedBy')),

            // Computed fields
            'document_type_label' => $this->getDocumentTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'is_expired' => $this->isExpired(),
            'is_approved' => $this->isApproved(),
            'days_until_expiry' => $this->getDaysUntilExpiry(),
            'file_size_formatted' => $this->getFormattedFileSize(),
            'verification_status' => $this->is_verified ? 'Verified' : 'Pending Verification',
        ];
    }

    private function getDocumentTypeLabel(): string
    {
        return match ($this->document_type) {
            'aadhaar_card' => 'Aadhaar Card',
            'pan_card' => 'PAN Card',
            'bank_passbook' => 'Bank Passbook',
            'experience_certificate' => 'Experience Certificate',
            'education_certificate' => 'Education Certificate',
            'skill_certificate' => 'Skill Certificate',
            'police_verification' => 'Police Verification',
            default => ucfirst(str_replace('_', ' ', $this->document_type))
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'expired' => 'Expired',
            default => ucfirst($this->status)
        };
    }

    private function getDaysUntilExpiry(): ?int
    {
        if (!$this->expiry_date) return null;

        $days = now()->diffInDays($this->expiry_date, false);
        return $days >= 0 ? $days : null;
    }

    private function getFormattedFileSize(): string
    {
        if (!$this->file_size) return 'Unknown';

        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = $this->file_size;
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
