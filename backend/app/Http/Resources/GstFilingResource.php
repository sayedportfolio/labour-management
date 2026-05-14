<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GstFilingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'gst_number' => $this->gst_number,
            'gst_return_type' => $this->gst_return_type,
            'hsn_sac_code' => $this->hsn_sac_code,
            'period_start' => $this->period_start,
            'period_end' => $this->period_end,
            'gross_turnover' => $this->gross_turnover,
            'taxable_turnover' => $this->taxable_turnover,
            'cgst_amount' => $this->cgst_amount,
            'sgst_amount' => $this->sgst_amount,
            'igst_amount' => $this->igst_amount,
            'cess_amount' => $this->cess_amount,
            'total_tax_amount' => $this->total_tax_amount,
            'interest_amount' => $this->interest_amount,
            'penalty_amount' => $this->penalty_amount,
            'total_payable_amount' => $this->total_payable_amount,
            'filing_status' => $this->filing_status,
            'due_date' => $this->due_date,
            'filed_at' => $this->filed_at,
            'filing_reference' => $this->filing_reference,
            'verified_at' => $this->verified_at,
            'verification_notes' => $this->verification_notes,
            'challan_number' => $this->challan_number,
            'challan_cin' => $this->challan_cin,
            'challan_date' => $this->challan_date,
            'bank_reference_number' => $this->bank_reference_number,
            'payment_mode' => $this->payment_mode,
            'notes' => $this->notes,
            'excel_file_path' => $this->excel_file_path,
            'excel_generated_at' => $this->excel_generated_at,
            'generated_by' => $this->generated_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'generator' => new UserResource($this->whenLoaded('generatedBy')),

            // Computed fields
            'formatted_total_amount' => '₹' . number_format($this->total_payable_amount, 2),
            'formatted_tax_amount' => '₹' . number_format($this->total_tax_amount, 2),
            'gst_breakdown' => $this->getGstBreakdown(),
            'return_type_label' => $this->getReturnTypeLabel(),
            'status_label' => $this->getStatusLabel(),
            'is_overdue' => $this->isOverdue(),
            'days_overdue' => $this->getDaysOverdue(),
            'can_be_filed' => $this->canBeFiled(),
        ];
    }

    private function getGstBreakdown(): array
    {
        return [
            'cgst' => [
                'amount' => $this->cgst_amount,
                'formatted' => '₹' . number_format($this->cgst_amount, 2),
                'percentage' => $this->taxable_turnover > 0 ? round(($this->cgst_amount / $this->taxable_turnover) * 100, 2) : 0
            ],
            'sgst' => [
                'amount' => $this->sgst_amount,
                'formatted' => '₹' . number_format($this->sgst_amount, 2),
                'percentage' => $this->taxable_turnover > 0 ? round(($this->sgst_amount / $this->taxable_turnover) * 100, 2) : 0
            ],
            'igst' => [
                'amount' => $this->igst_amount,
                'formatted' => '₹' . number_format($this->igst_amount, 2),
                'percentage' => $this->taxable_turnover > 0 ? round(($this->igst_amount / $this->taxable_turnover) * 100, 2) : 0
            ],
            'cess' => [
                'amount' => $this->cess_amount,
                'formatted' => '₹' . number_format($this->cess_amount, 2),
                'percentage' => $this->taxable_turnover > 0 ? round(($this->cess_amount / $this->taxable_turnover) * 100, 2) : 0
            ],
        ];
    }

    private function getReturnTypeLabel(): string
    {
        return match ($this->gst_return_type) {
            'gstr_1' => 'GSTR-1 (Outward Supplies)',
            'gstr_3b' => 'GSTR-3B (Monthly Return)',
            'gstr_4' => 'GSTR-4 (Composition Scheme)',
            'gstr_9' => 'GSTR-9 (Annual Return)',
            'gstr_9c' => 'GSTR-9C (Reconciliation Statement)',
            default => $this->gst_return_type ?? 'Unknown'
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->filing_status) {
            'draft' => 'Draft',
            'ready_for_filing' => 'Ready for Filing',
            'filed' => 'Filed',
            'verified' => 'Verified',
            'rejected' => 'Rejected',
            default => ucfirst(str_replace('_', ' ', $this->filing_status))
        };
    }

    private function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isFiled();
    }

    private function getDaysOverdue(): int
    {
        if (!$this->isOverdue()) return 0;

        return now()->diffInDays($this->due_date);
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
