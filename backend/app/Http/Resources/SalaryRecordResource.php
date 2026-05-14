<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalaryRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'company_id' => $this->company_id,
            'labour_id' => $this->labour_id,
            'salary_month' => $this->salary_month,
            'total_working_days' => $this->total_working_days,
            'present_days' => $this->present_days,
            'absent_days' => $this->absent_days,
            'working_hours' => $this->working_hours,
            'overtime_hours' => $this->overtime_hours,
            'basic_salary' => $this->basic_salary,
            'allowances' => $this->allowances ?? [], // Dynamic allowances array
            'deductions' => $this->deductions ?? [], // Dynamic deductions array
            'gross_salary' => $this->gross_salary,
            'total_deductions' => $this->total_deductions,
            'net_salary' => $this->net_salary,
            'payment_status' => $this->payment_status,
            'payment_date' => $this->payment_date,
            'payment_method' => $this->payment_method,
            'remarks' => $this->remarks,
            'transaction_id' => $this->transaction_id,
            'status' => $this->status,
            'approved_by' => $this->approved_by,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'company' => new CompanyResource($this->whenLoaded('company')),
            'labour' => $this->whenLoaded('labour') ? new LabourResource($this->labour) : [
                'id' => $this->labour_id,
                'name' => 'Labour Name Not Available',
                'full_name' => 'Labour Name Not Available',
                'first_name' => 'N/A',
                'last_name' => 'N/A'
            ],
            'approvedBy' => new UserResource($this->whenLoaded('approvedBy')),

            // Computed fields
            'formatted_net_salary' => '₹' . number_format($this->net_salary, 2),
            'formatted_gross_salary' => '₹' . number_format($this->gross_salary, 2),
            'formatted_basic_salary' => '₹' . number_format($this->basic_salary, 2),
            'formatted_deductions' => '₹' . number_format($this->total_deductions, 2),
            'salary_month_display' => $this->salary_month?->format('M Y'),
            'attendance_percentage' => $this->getAttendancePercentage(),
            'status_label' => $this->getStatusLabel(),
            'is_approved' => $this->isApproved(),
            'is_pending' => $this->isPending(),
            'leave_days' => $this->absent_days,
            'total_earnings' => $this->getTotalEarnings(),
            'total_contributions' => $this->getTotalContributions(),
            'take_home_pay' => $this->net_salary,
        ];
    }

    private function getStatusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Pending Approval',
            'approved' => 'Approved',
            'paid' => 'Paid',
            'rejected' => 'Rejected',
            default => ucfirst($this->status)
        };
    }

    private function getTotalEarnings(): array
    {
        $earnings = [
            'basic_salary' => $this->basic_salary,
            'total_allowances' => 0,
            'total' => $this->gross_salary,
        ];

        // Calculate total allowances from dynamic allowances array
        if ($this->allowances && is_array($this->allowances)) {
            foreach ($this->allowances as $allowance) {
                $earnings['total_allowances'] += $allowance['amount'] ?? 0;
            }
        }

        return $earnings;
    }

    private function getTotalContributions(): array
    {
        $contributions = [
            'pf_employee' => 0,
            'esi_employee' => 0,
            'professional_tax' => 0,
            'other_deductions' => 0,
            'total' => $this->total_deductions,
        ];

        // Calculate contributions from dynamic deductions array
        if ($this->deductions && is_array($this->deductions)) {
            foreach ($this->deductions as $deduction) {
                $amount = $deduction['amount'] ?? 0;
                $type = $deduction['type'] ?? '';

                if ($type === 'statutory') {
                    $statutoryType = $deduction['statutory_type'] ?? '';
                    switch ($statutoryType) {
                        case 'pf':
                            $contributions['pf_employee'] += $amount;
                            break;
                        case 'esi':
                            $contributions['esi_employee'] += $amount;
                            break;
                        case 'professional_tax':
                            $contributions['professional_tax'] += $amount;
                            break;
                    }
                } else {
                    $contributions['other_deductions'] += $amount;
                }
            }
        }

        return $contributions;
    }
}
