<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyDocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'document_type' => $this->document_type,
            'title' => $this->title,
            'document_number' => $this->document_number,
            'file_path' => $this->file_path,
            'file_name' => $this->file_name,
            'file_size' => $this->file_size,
            'mime_type' => $this->mime_type,
            'issue_date' => $this->issue_date,
            'expiry_date' => $this->expiry_date,
            'status' => $this->status,
            'notes' => $this->notes,
            'uploaded_by' => $this->uploaded_by,
            'verified_by' => $this->verified_by,
            'verified_at' => $this->verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'uploadedBy' => new UserResource($this->whenLoaded('uploadedBy')),
            'verifiedBy' => new UserResource($this->whenLoaded('verifiedBy')),

            // Computed fields
            'document_type_label' => $this->getDocumentTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'is_expired' => $this->isExpired(),
            'is_verified' => $this->isVerified(),
            'days_until_expiry' => $this->getDaysUntilExpiry(),
            'file_size_formatted' => $this->getFormattedFileSize(),
        ];
    }

    private function getDocumentTypeLabel(): string
    {
        return match ($this->document_type) {
            'gst_certificate' => 'GST Certificate',
            'pan_card' => 'PAN Card',
            'incorporation_certificate' => 'Incorporation Certificate',
            'pf_registration' => 'PF Registration',
            'esi_registration' => 'ESI Registration',
            'professional_tax' => 'Professional Tax Certificate',
            default => ucfirst(str_replace('_', ' ', $this->document_type))
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending Verification',
            'active' => 'Active',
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
