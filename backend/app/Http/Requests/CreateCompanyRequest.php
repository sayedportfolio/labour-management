<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array(
            'user_id' => 'required|exists:users,id',
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:companies,email',
            'phone' => 'nullable|string|max:20',
            'industry' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'pincode' => 'nullable|string|max:10',
            'gst_number' => 'nullable|string|max:15|unique:companies,gst_number',
            'pan_number' => 'nullable|string|max:10|unique:companies,pan_number',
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
