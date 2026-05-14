<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreateAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Implement authorization logic
    }

    public function rules(): array
    {
        return array(
            'labour_id' => 'required|exists:labours,id',
            'attendance_date' => 'required|date',
            'check_in_time' => 'nullable|date_format:H:i:s',
            'check_out_time' => 'nullable|date_format:H:i:s|after:check_in_time',
            'working_hours' => 'nullable|numeric|min:0|max:24',
            'status' => 'required|in:present,absent,half_day,leave',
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
