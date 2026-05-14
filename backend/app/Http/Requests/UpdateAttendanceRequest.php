<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array (
  'labour_id' => 'sometimes|required|exists:labours,id',
  'date' => 'sometimes|required|date',
  'check_in_time' => 'sometimes|nullable|date_format:H:i:s',
  'check_out_time' => 'sometimes|nullable|date_format:H:i:s|after:check_in_time',
  'hours_worked' => 'sometimes|nullable|numeric|min:0|max:24',
  'status' => 'sometimes|required|in:present,absent,half_day,leave',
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
