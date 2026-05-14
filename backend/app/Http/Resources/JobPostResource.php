<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class JobPostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'title' => $this->title,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'job_type' => $this->job_type,
            'work_location' => $this->work_location,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'salary_currency' => $this->salary_currency,
            'required_skills' => $this->required_skills,
            'vacancies' => $this->vacancies,
            'application_deadline' => $this->application_deadline,
            'status' => $this->status,
            'benefits' => $this->benefits,
            'contact_email' => $this->contact_email,
            'contact_phone' => $this->contact_phone,
            'is_active' => $this->is_active,
            'published_at' => $this->published_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),

            // Computed fields
            'salary_range' => $this->getSalaryRange(),
            'is_published' => $this->isPublished(),
            'is_expired' => $this->isExpired(),
            'available_vacancies' => $this->getAvailableVacancies(),
            'application_deadline_display' => $this->application_deadline?->format('M j, Y'),
            'days_until_deadline' => $this->application_deadline ? max(0, now()->diffInDays($this->application_deadline)) : null,
            'status_label' => $this->getStatusLabel(),
        ];
    }

    private function getSalaryRange(): string
    {
        if (!$this->salary_min && !$this->salary_max) return 'Not specified';

        $min = $this->salary_min ? '₹' . number_format($this->salary_min, 0) : '';
        $max = $this->salary_max ? '₹' . number_format($this->salary_max, 0) : '';

        if ($min && $max) {
            return "{$min} - {$max}";
        } elseif ($min) {
            return "{$min}+";
        } elseif ($max) {
            return "Up to {$max}";
        }

        return 'Not specified';
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'published' => 'Published',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status)
        };
    }
}
