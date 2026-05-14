<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateJobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'job_post_id' => 'sometimes|required|exists:job_posts,id',
  'labour_id' => 'sometimes|required|exists:labours,id',
  'cover_letter' => 'sometimes|nullable|string|max:1000',
  'expected_salary' => 'sometimes|nullable|numeric|min:0',
  'availability_date' => 'sometimes|nullable|date',
  'status' => 'sometimes|required|in:pending,reviewed,shortlisted,rejected,accepted',
  'notes' => 'sometimes|nullable|string|max:500',
);
    }

    public function messages(): array
    {
        return [
            // Add custom messages here
        ];
    }
}
