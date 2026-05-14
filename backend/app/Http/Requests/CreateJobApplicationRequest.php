<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'job_post_id' => 'required|exists:job_posts,id',
  'labour_id' => 'required|exists:labours,id',
  'cover_letter' => 'nullable|string|max:1000',
  'expected_salary' => 'nullable|numeric|min:0',
  'availability_date' => 'nullable|date',
  'status' => 'required|in:pending,reviewed,shortlisted,rejected,accepted',
  'notes' => 'nullable|string|max:500',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
