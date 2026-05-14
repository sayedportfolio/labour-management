<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'company_id' => 'sometimes|required|exists:companies,id',
  'title' => 'sometimes|required|string|max:255',
  'description' => 'sometimes|required|string',
  'job_type' => 'sometimes|required|in:full_time,part_time,contract,temporary',
  'experience_required' => 'sometimes|nullable|string|max:100',
  'salary_min' => 'sometimes|nullable|numeric|min:0',
  'salary_max' => 'sometimes|nullable|numeric|min:0|gte:salary_min',
  'location' => 'sometimes|nullable|string|max:255',
  'skills_required' => 'sometimes|nullable|string',
  'application_deadline' => 'sometimes|nullable|date|after:today',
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
