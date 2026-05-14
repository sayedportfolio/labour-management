<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Validator;
use Illuminate\Support\Str;

class ValidationException extends Exception
{
    protected $validationErrors;
    protected $formattedErrors;

    // User-friendly field name mappings
    const FIELD_NAMES = [
        'email' => 'Email Address',
        'password' => 'Password',
        'password_confirmation' => 'Password Confirmation',
        'name' => 'Full Name',
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'phone' => 'Phone Number',
        'address' => 'Address',
        'city' => 'City',
        'state' => 'State',
        'pincode' => 'PIN Code',
        'aadhar_number' => 'Aadhar Number',
        'pan_number' => 'PAN Number',
        'bank_account_number' => 'Bank Account Number',
        'bank_name' => 'Bank Name',
        'ifsc_code' => 'IFSC Code',
        'designation' => 'Designation',
        'department' => 'Department',
        'basic_salary' => 'Basic Salary',
        'date_of_birth' => 'Date of Birth',
        'gender' => 'Gender',
        'joining_date' => 'Joining Date',
        'user_id' => 'User',
        'labour_id' => 'Labour',
        'company_id' => 'Company',
        'job_post_id' => 'Job Post',
        'cover_letter' => 'Cover Letter',
        'expected_salary' => 'Expected Salary',
        'availability_date' => 'Availability Date',
        'advance_amount' => 'Advance Amount',
        'purpose' => 'Purpose',
        'total_installments' => 'Total Installments',
        'advance_date' => 'Advance Date',
        'overtime_date' => 'Overtime Date',
        'overtime_hours' => 'Overtime Hours',
        'hourly_rate' => 'Hourly Rate',
        'overtime_amount' => 'Overtime Amount',
        'leave_type' => 'Leave Type',
        'start_date' => 'Start Date',
        'end_date' => 'End Date',
        'total_days' => 'Total Days',
        'reason' => 'Reason',
        'contact_number' => 'Contact Number',
        'emergency_contact' => 'Emergency Contact',
        'gst_number' => 'GST Number',
        'industry' => 'Industry',
        'invoice_number' => 'Invoice Number',
        'client_name' => 'Client Name',
        'total_amount' => 'Total Amount',
        'due_date' => 'Due Date',
        'year_month' => 'Year-Month',
        'attendance_date' => 'Attendance Date',
        'check_in_time' => 'Check-in Time',
        'check_out_time' => 'Check-out Time',
        'working_hours' => 'Working Hours',
        'status' => 'Status',
        'notes' => 'Notes',
    ];

    // User-friendly validation rule messages
    const RULE_MESSAGES = [
        'required' => 'This field is required',
        'email' => 'Please enter a valid email address',
        'unique' => 'This value is already taken',
        'min' => 'Minimum :min characters required',
        'max' => 'Maximum :max characters allowed',
        'size' => 'Must be exactly :size characters',
        'numeric' => 'Must be a number',
        'integer' => 'Must be a whole number',
        'date' => 'Please enter a valid date',
        'after' => 'Must be after :date',
        'before' => 'Must be before :date',
        'exists' => 'Selected value does not exist',
        'in' => 'Invalid value selected',
        'regex' => 'Invalid format',
        'confirmed' => 'Confirmation does not match',
        'digits' => 'Must be :digits digits',
        'between' => 'Must be between :min and :max',
    ];

    public function __construct(Validator $validator, int $code = 0, ?\Throwable $previous = null)
    {
        $this->validationErrors = $validator->errors();
        $this->formattedErrors = $this->formatValidationErrors();
        $message = 'Please correct the following errors and try again';
        parent::__construct($message, $code, $previous);
    }

    public function getValidationErrors(): array
    {
        return $this->validationErrors->toArray();
    }

    public function getFormattedErrors(): array
    {
        return $this->formattedErrors;
    }

    protected function formatValidationErrors(): array
    {
        $formatted = [];

        foreach ($this->validationErrors->toArray() as $field => $messages) {
            $fieldName = self::FIELD_NAMES[$field] ?? Str::title(str_replace(['_', '-'], ' ', $field));
            $formatted[$field] = [];

            foreach ($messages as $message) {
                // Convert technical validation messages to user-friendly ones
                $userFriendlyMessage = $this->makeUserFriendly($message, $field);
                $formatted[$field][] = $userFriendlyMessage;
            }
        }

        return $formatted;
    }

    protected function makeUserFriendly(string $message, string $field): string
    {
        // Handle common validation patterns
        if (str_contains($message, 'required')) {
            $fieldName = self::FIELD_NAMES[$field] ?? Str::title(str_replace(['_', '-'], ' ', $field));
            return "$fieldName is required";
        }

        if (str_contains($message, 'unique')) {
            $fieldName = self::FIELD_NAMES[$field] ?? Str::title(str_replace(['_', '-'], ' ', $field));
            return "This $fieldName is already in use";
        }

        if (str_contains($message, 'exists')) {
            $fieldName = self::FIELD_NAMES[$field] ?? Str::title(str_replace(['_', '-'], ' ', $field));
            return "Selected $fieldName is not valid";
        }

        if (preg_match('/must be (\d+) characters/', $message, $matches)) {
            return "Must be exactly {$matches[1]} characters";
        }

        if (preg_match('/minimum (\d+) characters/', $message, $matches)) {
            return "Must be at least {$matches[1]} characters long";
        }

        if (preg_match('/maximum (\d+) characters/', $message, $matches)) {
            return "Must not exceed {$matches[1]} characters";
        }

        if (str_contains($message, 'valid email')) {
            return "Please enter a valid email address";
        }

        if (str_contains($message, 'numeric')) {
            return "Please enter a valid number";
        }

        if (str_contains($message, 'date')) {
            return "Please enter a valid date";
        }

        // Return original message if no pattern matches
        return $message;
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $this->getMessage(),
            'errors' => $this->formattedErrors,
            'error_code' => 'ValidationError',
            'timestamp' => now()->toISOString(),
            // Include raw errors for debugging if in development
            'raw_errors' => config('app.debug') ? $this->getValidationErrors() : null,
        ], 422);
    }
}
