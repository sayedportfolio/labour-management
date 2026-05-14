<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabourAdvanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'advance_amount' => $this->advance_amount,
            'installment_amount' => $this->installment_amount,
            'total_installments' => $this->total_installments,
            'remaining_installments' => $this->remaining_installments,
            'remaining_balance' => $this->remaining_balance,
            'advance_date' => $this->advance_date,
            'start_deduction_date' => $this->start_deduction_date,
            'purpose' => $this->purpose,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour' => new LabourResource($this->whenLoaded('labour')),
            'approver' => new UserResource($this->whenLoaded('approvedBy')),

            // Computed fields
            'formatted_advance_amount' => '₹' . number_format($this->advance_amount, 2),
            'formatted_remaining_balance' => '₹' . number_format($this->remaining_balance, 2),
            'completion_percentage' => $this->getCompletionPercentage(),
            'is_completed' => $this->remaining_balance <= 0,
            'next_installment_date' => $this->getNextInstallmentDate(),
        ];
    }

    private function getCompletionPercentage(): float
    {
        if ($this->advance_amount <= 0) return 0;

        $paidAmount = $this->advance_amount - $this->remaining_balance;
        return round(($paidAmount / $this->advance_amount) * 100, 2);
    }

    private function getNextInstallmentDate(): ?string
    {
        if ($this->remaining_installments <= 0) return null;

        // Assuming monthly installments starting from start_deduction_date
        $completedInstallments = $this->total_installments - $this->remaining_installments;

        if ($this->start_deduction_date) {
            return $this->start_deduction_date->copy()->addMonths($completedInstallments)->format('Y-m-d');
        }

        return null;
    }
}
