<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateJobPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'company_id' => 'required|exists:companies,id',
  'title' => 'required|string|max:255',
  'description' => 'required|string',
  'job_type' => 'required|in:full_time,part_time,contract,temporary',
  'experience_required' => 'nullable|string|max:100',
  'salary_min' => 'nullable|numeric|min:0',
  'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
  'location' => 'nullable|string|max:255',
  'skills_required' => 'nullable|string',
  'application_deadline' => 'nullable|date|after:today',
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
