<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LabourResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'employee_id' => $this->employee_id,
            'company_id' => $this->company_id,
            'current_employer_id' => $this->current_employer_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_birth' => $this->date_of_birth,
            'gender' => $this->gender,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'pincode' => $this->pincode,
            'aadhaar_number' => $this->aadhaar_number,
            'pan_number' => $this->pan_number,
            'bank_name' => $this->bank_name,
            'bank_account_number' => $this->bank_account_number,
            'bank_ifsc_code' => $this->bank_ifsc_code,
            // Backward compatibility keys
            'account_number' => $this->bank_account_number,
            'ifsc_code' => $this->bank_ifsc_code,
            'skill_category' => $this->skill_category,
            'skills' => $this->skills,
            'experience_years' => $this->experience_years,
            'experience' => $this->experience,
            'daily_wage_rate' => $this->daily_wage_rate,
            'education_level' => $this->education_level,
            'is_verified' => $this->is_verified,
            'is_active' => $this->is_active,
            'profile_photo_path' => $this->profile_photo_path,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relationships
            'user' => new UserResource($this->whenLoaded('user')),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'currentEmployer' => new CompanyResource($this->whenLoaded('currentEmployer')),
            'documents' => LabourDocumentResource::collection($this->whenLoaded('documents')),
            'salaryRecords' => SalaryRecordResource::collection($this->whenLoaded('salaryRecords')),
            'attendances' => AttendanceResource::collection($this->whenLoaded('attendances')),

            // Computed fields
            'name' => $this->first_name . ' ' . $this->last_name,
            'full_name' => $this->first_name . ' ' . $this->last_name,
            'age' => $this->date_of_birth ? now()->diffInYears($this->date_of_birth) : null,
            'verification_status' => $this->is_verified ? 'Verified' : 'Pending Verification',
            'status' => $this->is_active ? 'Active' : 'Inactive',
            'profile_complete' => $this->isProfileComplete(),
            'skills_list' => $this->skills ? explode(',', $this->skills) : [],
        ];
    }

    private function isProfileComplete(): bool
    {
        return !empty($this->first_name) &&
            !empty($this->last_name) &&
            !empty($this->email) &&
            !empty($this->phone) &&
            !empty($this->aadhaar_number) &&
            !empty($this->pan_number) &&
            $this->is_verified;
    }
}
