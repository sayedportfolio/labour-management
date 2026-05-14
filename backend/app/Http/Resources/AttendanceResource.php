<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'attendance_date' => $this->attendance_date,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'working_hours' => $this->working_hours,
            'overtime_hours' => $this->overtime_hours,
            'status' => $this->status,
            'notes' => $this->notes,
            'marked_by_type' => $this->marked_by_type,
            'marked_by' => $this->marked_by,
            'location_data' => $this->location_data,
            'is_verified' => $this->is_verified,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour' => $this->whenLoaded('labour') ? [
                'id' => $this->labour->id,
                'name' => $this->labour->first_name . ' ' . $this->labour->last_name,
                'full_name' => $this->labour->first_name . ' ' . $this->labour->last_name,
                'first_name' => $this->labour->first_name,
                'last_name' => $this->labour->last_name,
            ] : null,
            'markedBy' => new UserResource($this->whenLoaded('markedBy')),
            'overtimes' => LabourOvertimeResource::collection($this->whenLoaded('overtimes')),

            // Computed fields
            'status_label' => $this->getStatusLabel(),
            'formatted_working_hours' => $this->working_hours ? $this->working_hours . ' hours' : null,
            'formatted_overtime_hours' => $this->overtime_hours ? $this->overtime_hours . ' hours' : null,
            'total_hours_worked' => $this->getTotalHoursWorked(),
            'is_present' => $this->isPresent(),
            'has_overtime' => $this->hasOvertime(),
            'check_in_display' => $this->check_in_time?->format('H:i'),
            'check_out_display' => $this->check_out_time?->format('H:i'),
            'attendance_date_display' => $this->attendance_date?->format('M j, Y'),
        ];
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'present' => 'Present',
            'absent' => 'Absent',
            'half_day' => 'Half Day',
            'holiday' => 'Holiday',
            'leave' => 'On Leave',
            'not_marked' => 'Not Marked',
            default => ucfirst($this->status)
        };
    }

    private function getTotalHoursWorked(): string
    {
        $total = $this->resource->getTotalHoursWorked();
        return $total > 0 ? $total . ' hours' : '0 hours';
    }
}
