<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateLabourRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'user_id' => 'required|exists:users,id',
  'current_employer_id' => 'nullable|exists:companies,id',
  'employee_id' => 'nullable|string|max:50',
  'full_name' => 'required|string|max:255',
  'date_of_birth' => 'nullable|date|before:today',
  'gender' => 'nullable|in:male,female,other',
  'phone' => 'nullable|string|max:20',
  'emergency_contact' => 'nullable|string|max:20',
  'address' => 'nullable|string',
  'city' => 'nullable|string|max:255',
  'state' => 'nullable|string|max:255',
  'pincode' => 'nullable|string|max:10',
  'aadhar_number' => 'nullable|string|max:12',
  'pan_number' => 'nullable|string|max:10',
  'bank_name' => 'nullable|string|max:255',
  'account_number' => 'nullable|string|max:20',
  'ifsc_code' => 'nullable|string|max:11',
  'joining_date' => 'nullable|date',
  'salary' => 'nullable|numeric|min:0',
  'is_active' => 'boolean',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
