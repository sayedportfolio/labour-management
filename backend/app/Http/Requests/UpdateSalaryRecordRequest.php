<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSalaryRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'labour_id' => 'sometimes|required|exists:labours,id',
  'month' => 'sometimes|required|integer|min:1|max:12',
  'year' => 'sometimes|required|integer|min:2020|max:2027',
  'basic_salary' => 'sometimes|required|numeric|min:0',
  'hra' => 'sometimes|nullable|numeric|min:0',
  'conveyance' => 'sometimes|nullable|numeric|min:0',
  'medical' => 'sometimes|nullable|numeric|min:0',
  'lta' => 'sometimes|nullable|numeric|min:0',
  'other_allowances' => 'sometimes|nullable|numeric|min:0',
  'provident_fund' => 'sometimes|nullable|numeric|min:0',
  'professional_tax' => 'sometimes|nullable|numeric|min:0',
  'income_tax' => 'sometimes|nullable|numeric|min:0',
  'other_deductions' => 'sometimes|nullable|numeric|min:0',
  'gross_salary' => 'sometimes|required|numeric|min:0',
  'net_salary' => 'sometimes|required|numeric|min:0',
  'payment_date' => 'sometimes|nullable|date',
  'payment_status' => 'sometimes|required|in:pending,paid,failed',
  'remarks' => 'sometimes|nullable|string|max:500',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
