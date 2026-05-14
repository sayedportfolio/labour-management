<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'payment_type' => $this->payment_type,
            'payment_method' => $this->payment_method,
            'transaction_id' => $this->transaction_id,
            'reference_number' => $this->reference_number,
            'description' => $this->description,
            'status' => $this->status,
            'paid_at' => $this->paid_at,
            'due_date' => $this->due_date,
            'processed_by' => $this->processed_by,
            'gateway_response' => $this->gateway_response,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour' => new LabourResource($this->whenLoaded('labour')),
            'processedBy' => new UserResource($this->whenLoaded('processedBy')),

            // Computed fields
            'formatted_amount' => $this->getFormattedAmount(),
            'payment_type_label' => $this->getPaymentTypeLabel(),
            'payment_method_label' => $this->getPaymentMethodLabel(),
            'status_label' => $this->getStatusLabel(),
            'is_successful' => $this->isSuccessful(),
            'is_pending' => $this->isPending(),
            'is_failed' => $this->isFailed(),
            'paid_at_display' => $this->paid_at?->format('M j, Y H:i'),
            'due_date_display' => $this->due_date?->format('M j, Y'),
            'is_overdue' => $this->isOverdue(),
            'days_overdue' => $this->getDaysOverdue(),
        ];
    }

    private function getPaymentTypeLabel(): string
    {
        return match ($this->payment_type) {
            'salary' => 'Salary Payment',
            'advance' => 'Advance Payment',
            'bonus' => 'Bonus Payment',
            'reimbursement' => 'Reimbursement',
            'overtime' => 'Overtime Payment',
            'subscription' => 'Subscription Payment',
            'compliance_fee' => 'Compliance Fee',
            default => ucfirst(str_replace('_', ' ', $this->payment_type))
        };
    }

    private function getPaymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'bank_transfer' => 'Bank Transfer',
            'cash' => 'Cash',
            'cheque' => 'Cheque',
            'upi' => 'UPI',
            'net_banking' => 'Net Banking',
            'wallet' => 'Digital Wallet',
            default => ucfirst(str_replace('_', ' ', $this->payment_method))
        };
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending',
            'processing' => 'Processing',
            'completed' => 'Completed',
            'failed' => 'Failed',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
            default => ucfirst($this->status)
        };
    }

    private function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && !$this->isSuccessful();
    }

    private function getDaysOverdue(): ?int
    {
        if (!$this->isOverdue()) return null;

        return now()->diffInDays($this->due_date);
    }
}
