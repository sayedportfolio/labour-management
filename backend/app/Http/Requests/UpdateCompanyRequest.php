<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        // Get company ID - either from route parameter (admin) or authenticated user (company profile)
        $companyId = $this->route('company'); // For admin routes: /admin/companies/{company}

        if (!$companyId) {
            // For company profile routes: /company/profile
            $user = $this->user(); // Get authenticated user
            if ($user && $user->company) {
                $companyId = $user->company->id;
            }
        }

        return array(
            'name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|unique:companies,email,' . $companyId,
            'phone' => 'sometimes|nullable|string|max:20',
            'industry' => 'sometimes|nullable|string|max:255',
            'address' => 'sometimes|nullable|string',
            'city' => 'sometimes|nullable|string|max:255',
            'state' => 'sometimes|nullable|string|max:255',
            'pincode' => 'sometimes|nullable|string|max:10',
            'gst_number' => 'sometimes|nullable|string|max:15|unique:companies,gst_number,' . $companyId,
            'pan_number' => 'sometimes|nullable|string|max:10|unique:companies,pan_number,' . $companyId,
            'contact_person' => 'sometimes|nullable|string|max:255',
            'contact_person_phone' => 'sometimes|nullable|string|max:20',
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
