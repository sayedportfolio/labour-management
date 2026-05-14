<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateSalaryRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'labour_id' => 'required|exists:labours,id',
  'month' => 'required|integer|min:1|max:12',
  'year' => 'required|integer|min:2020|max:2027',
  'basic_salary' => 'required|numeric|min:0',
  'hra' => 'nullable|numeric|min:0',
  'conveyance' => 'nullable|numeric|min:0',
  'medical' => 'nullable|numeric|min:0',
  'lta' => 'nullable|numeric|min:0',
  'other_allowances' => 'nullable|numeric|min:0',
  'provident_fund' => 'nullable|numeric|min:0',
  'professional_tax' => 'nullable|numeric|min:0',
  'income_tax' => 'nullable|numeric|min:0',
  'other_deductions' => 'nullable|numeric|min:0',
  'gross_salary' => 'required|numeric|min:0',
  'net_salary' => 'required|numeric|min:0',
  'payment_date' => 'nullable|date',
  'payment_status' => 'required|in:pending,paid,failed',
  'remarks' => 'nullable|string|max:500',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
