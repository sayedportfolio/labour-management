<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyInvoiceResource extends JsonResource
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
            'invoice_number' => $this->invoice_number,
            'invoice_type' => $this->invoice_type,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id,
            'invoice_date' => $this->invoice_date,
            'due_date' => $this->due_date,
            'billing_period' => $this->billing_period,
            'client_name' => $this->client_name,
            'client_address' => $this->client_address,
            'client_email' => $this->client_email,
            'client_phone' => $this->client_phone,
            'client_gst' => $this->client_gst,
            'description' => $this->description,
            'items' => $this->items,
            'subtotal' => $this->subtotal,
            'tax_amount' => $this->tax_amount,
            'discount_amount' => $this->discount_amount,
            'total_amount' => $this->total_amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'notes' => $this->notes,
            'pdf_path' => $this->pdf_path,
            'sent_at' => $this->sent_at,
            'paid_at' => $this->paid_at,
            'is_overdue' => $this->isOverdue(),
            'company' => [
                'id' => $this->company->id,
                'name' => $this->company->name,
                'email' => $this->company->email,
                'phone' => $this->company->phone,
                'address' => $this->company->address,
                'gst_number' => $this->company->gst_number,
                'pan_number' => $this->company->pan_number,
            ],
            'creator' => [
                'id' => $this->creator->id,
                'name' => $this->creator->name,
                'email' => $this->creator->email,
            ],
            'formatted_total' => $this->getFormattedTotal(),
            'status_color' => $this->getStatusColor(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
