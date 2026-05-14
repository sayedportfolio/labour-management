<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabourOvertimeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'attendance_id' => $this->attendance_id,
            'overtime_date' => $this->overtime_date,
            'overtime_hours' => $this->overtime_hours,
            'hourly_rate' => $this->hourly_rate,
            'overtime_multiplier' => $this->overtime_multiplier,
            'overtime_amount' => $this->overtime_amount,
            'overtime_type' => $this->overtime_type,
            'description' => $this->description,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at,
            'paid_at' => $this->paid_at,
            'notes' => $this->notes,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour' => new LabourResource($this->whenLoaded('labour')),
            'attendance' => new AttendanceResource($this->whenLoaded('attendance')),
            'approver' => new UserResource($this->whenLoaded('approvedBy')),

            // Computed fields
            'formatted_overtime_amount' => '₹' . number_format($this->overtime_amount, 2),
            'overtime_rate_description' => $this->getOvertimeRateDescription(),
            'is_paid' => $this->paid_at !== null,
            'can_be_approved' => $this->status === 'pending',
        ];
    }

    private function getOvertimeRateDescription(): string
    {
        $baseRate = $this->hourly_rate;
        $multiplier = $this->overtime_multiplier;

        if ($multiplier == 1.5) {
            return "₹{$baseRate} × 1.5 = ₹" . number_format($baseRate * 1.5, 2) . '/hour (Regular Overtime)';
        } elseif ($multiplier == 2) {
            return "₹{$baseRate} × 2 = ₹" . number_format($baseRate * 2, 2) . '/hour (Double Time)';
        } else {
            return "₹{$baseRate} × {$multiplier} = ₹" . number_format($baseRate * $multiplier, 2) . '/hour';
        }
    }
}
