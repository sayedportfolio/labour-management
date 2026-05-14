<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobApplicationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'job_post_id' => $this->job_post_id,
            'labour_id' => $this->labour_id,
            'cover_letter' => $this->cover_letter,
            'additional_info' => $this->additional_info,
            'status' => $this->status,
            'notes' => $this->notes,
            'applied_at' => $this->applied_at,
            'reviewed_at' => $this->reviewed_at,
            'reviewed_by' => $this->reviewed_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'job_post' => new JobPostResource($this->whenLoaded('jobPost')),
            'labour' => new LabourResource($this->whenLoaded('labour')),
            'reviewer' => new UserResource($this->whenLoaded('reviewedBy')),

            // Computed fields
            'status_label' => $this->getStatusLabel(),
            'is_pending' => $this->isPending(),
            'is_selected' => $this->isSelected(),
            'is_rejected' => $this->isRejected(),
            'applied_date_display' => $this->applied_at?->format('M j, Y'),
            'reviewed_date_display' => $this->reviewed_at?->format('M j, Y'),
            'days_since_applied' => $this->applied_at ? now()->diffInDays($this->applied_at) : null,
            'can_be_reviewed' => $this->canBeReviewed(),
        ];
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Under Review',
            'shortlisted' => 'Shortlisted',
            'selected' => 'Selected',
            'rejected' => 'Rejected',
            'withdrawn' => 'Withdrawn',
            default => ucfirst($this->status)
        };
    }

    private function isPending(): bool
    {
        return $this->status === 'pending';
    }

    private function isSelected(): bool
    {
        return $this->status === 'selected';
    }

    private function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    private function canBeReviewed(): bool
    {
        return in_array($this->status, ['pending', 'shortlisted']);
    }
}
