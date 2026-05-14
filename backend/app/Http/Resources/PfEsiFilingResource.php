<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PfEsiFilingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'compliance_type' => $this->compliance_type,
            'establishment_code' => $this->establishment_code,
            'tan_number' => $this->tan_number,
            'period_start' => $this->period_start,
            'period_end' => $this->period_end,
            'total_employees' => $this->total_employees,
            'total_wages' => $this->total_wages,
            'employer_contribution' => $this->employer_contribution,
            'employee_contribution' => $this->employee_contribution,
            'total_payable_amount' => $this->total_payable_amount,
            'filing_status' => $this->filing_status,
            'due_date' => $this->due_date,
            'filed_at' => $this->filed_at,
            'filing_reference' => $this->filing_reference,
            'verified_at' => $this->verified_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'generator' => new UserResource($this->whenLoaded('generatedBy')),

            // Computed fields
            'formatted_total_amount' => '₹' . number_format($this->total_payable_amount, 2),
            'compliance_type_label' => $this->getComplianceTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'is_overdue' => $this->isOverdue(),
            'can_be_filed' => $this->canBeFiled(),
        ];
    }

    private function getComplianceTypeLabel(): string
    {
        return match ($this->compliance_type) {
            'pf' => 'Provident Fund (PF)',
            'esi' => 'Employee State Insurance (ESI)',
            default => ucfirst($this->compliance_type ?? 'Unknown')
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->filing_status) {
            'draft' => 'Draft',
            'ready_for_filing' => 'Ready for Filing',
            'filed' => 'Filed',
            'verified' => 'Verified',
            default => ucfirst(str_replace('_', ' ', $this->filing_status))
        };
    }

    private function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isFiled();
    }

    private function canBeFiled(): bool
    {
        return in_array($this->filing_status, ['ready_for_filing', 'draft']);
    }

    private function isFiled(): bool
    {
        return in_array($this->filing_status, ['filed', 'verified']);
    }
}
