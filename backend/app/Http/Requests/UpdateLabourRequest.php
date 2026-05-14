<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateLabourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'user_id' => 'sometimes|required|exists:users,id',
  'current_employer_id' => 'sometimes|nullable|exists:companies,id',
  'employee_id' => 'sometimes|nullable|string|max:50|unique:labours,employee_id,{id}',
  'full_name' => 'sometimes|required|string|max:255',
  'date_of_birth' => 'sometimes|nullable|date|before:today',
  'gender' => 'sometimes|nullable|in:male,female,other',
  'phone' => 'sometimes|nullable|string|max:20',
  'emergency_contact' => 'sometimes|nullable|string|max:20',
  'address' => 'sometimes|nullable|string',
  'city' => 'sometimes|nullable|string|max:255',
  'state' => 'sometimes|nullable|string|max:255',
  'pincode' => 'sometimes|nullable|string|max:10',
  'aadhar_number' => 'sometimes|nullable|string|max:12|unique:labours,aadhar_number,{id}',
  'pan_number' => 'sometimes|nullable|string|max:10|unique:labours,pan_number,{id}',
  'bank_name' => 'sometimes|nullable|string|max:255',
  'account_number' => 'sometimes|nullable|string|max:20',
  'ifsc_code' => 'sometimes|nullable|string|max:11',
  'joining_date' => 'sometimes|nullable|date',
  'salary' => 'sometimes|nullable|numeric|min:0',
  'is_active' => 'sometimes|boolean',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
