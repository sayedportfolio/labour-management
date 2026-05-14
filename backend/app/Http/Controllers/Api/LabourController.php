<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Labour;
use App\Services\Contracts\LabourServiceInterface;
use App\Http\Resources\LabourResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Exceptions\BusinessException;

class LabourController extends Controller
{
    protected $labourService;

    public function __construct(LabourServiceInterface $labourService)
    {
        $this->labourService = $labourService;
    }

    /**
     * Super admin: list all labours with optional filters.
     */
    public function adminIndex(Request $request)
    {
        try {
            $perPage = (int) $request->get('per_page', 15);
            $search = $request->get('search');
            $companyId = $request->get('company_id');
            $status = $request->get('status');

            $query = Labour::query()
                ->with(['user:id,email', 'currentEmployer:id,name,email,phone'])
                ->withCount(['documents', 'attendances', 'salaryRecords'])
                ->orderByDesc('id');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%");
                });
            }

            if (!empty($companyId)) {
                $query->where('current_employer_id', $companyId);
            }

            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }

            $items = $query->paginate($perPage);

            $data = collect($items->items())->map(function ($labour) {
                return [
                    'id' => $labour->id,
                    'employee_id' => $labour->employee_id ?? ('EMP' . $labour->id),
                    'full_name' => trim($labour->first_name . ' ' . ($labour->last_name ?? '')),
                    'first_name' => $labour->first_name,
                    'last_name' => $labour->last_name,
                    'email' => $labour->email ?: optional($labour->user)->email,
                    'phone' => $labour->phone,
                    'is_active' => (bool) $labour->is_active,
                    'current_employer_id' => $labour->current_employer_id,
                    'company' => $labour->currentEmployer ? [
                        'id' => $labour->currentEmployer->id,
                        'name' => $labour->currentEmployer->name,
                        'email' => $labour->currentEmployer->email,
                    ] : null,
                    'documents_count' => $labour->documents_count ?? 0,
                    'attendance_count' => $labour->attendances_count ?? 0,
                    'salary_records_count' => $labour->salary_records_count ?? 0,
                    'created_at' => $labour->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $data,
                'meta' => [
                    'current_page' => $items->currentPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                    'last_page' => $items->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labours for admin', [], 0, $e);
        }
    }

    /**
     * Super admin: view a single labour with related details.
     */
    public function adminShow($id)
    {
        try {
            $labour = Labour::with([
                'user:id,email,name',
                'currentEmployer:id,name,email,phone,address,city,state,pincode',
                'documents:id,labour_id,document_type,document_number,file_name,status,created_at',
            ])
                ->withCount(['documents', 'attendances', 'salaryRecords', 'leaveRequests', 'advances'])
                ->find($id);

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $labour->id,
                    'employee_id' => $labour->employee_id ?? ('EMP' . $labour->id),
                    'full_name' => trim($labour->first_name . ' ' . ($labour->last_name ?? '')),
                    'first_name' => $labour->first_name,
                    'last_name' => $labour->last_name,
                    'email' => $labour->email ?: optional($labour->user)->email,
                    'phone' => $labour->phone,
                    'date_of_birth' => $labour->date_of_birth,
                    'aadhaar_number' => $labour->aadhaar_number,
                    'pan_number' => $labour->pan_number,
                    'address' => $labour->address,
                    'city' => $labour->city,
                    'state' => $labour->state,
                    'pincode' => $labour->pincode,
                    'emergency_contact_name' => $labour->emergency_contact_name,
                    'emergency_contact_phone' => $labour->emergency_contact_phone,
                    'bank_account_number' => $labour->bank_account_number,
                    'bank_ifsc_code' => $labour->bank_ifsc_code,
                    'bank_name' => $labour->bank_name,
                    'skills' => $labour->skills,
                    'experience' => $labour->experience,
                    'daily_wage_rate' => $labour->daily_wage_rate,
                    'is_verified' => (bool) $labour->is_verified,
                    'is_active' => (bool) $labour->is_active,
                    'created_at' => $labour->created_at,
                    'updated_at' => $labour->updated_at,
                    'company' => $labour->currentEmployer ? [
                        'id' => $labour->currentEmployer->id,
                        'name' => $labour->currentEmployer->name,
                        'email' => $labour->currentEmployer->email,
                        'phone' => $labour->currentEmployer->phone,
                        'address' => $labour->currentEmployer->address,
                        'city' => $labour->currentEmployer->city,
                        'state' => $labour->currentEmployer->state,
                        'pincode' => $labour->currentEmployer->pincode,
                    ] : null,
                    'documents' => $labour->documents->map(function ($doc) {
                        return [
                            'id' => $doc->id,
                            'document_type' => $doc->document_type,
                            'document_number' => $doc->document_number,
                            'file_name' => $doc->file_name,
                            'status' => $doc->status,
                            'created_at' => $doc->created_at,
                        ];
                    }),
                    'statistics' => [
                        'documents_count' => $labour->documents_count ?? 0,
                        'attendances_count' => $labour->attendances_count ?? 0,
                        'salary_records_count' => $labour->salary_records_count ?? 0,
                        'leave_requests_count' => $labour->leave_requests_count ?? 0,
                        'advances_count' => $labour->advances_count ?? 0,
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour details for admin', [], 0, $e);
        }
    }

    /**
     * Super admin: suspend a labour and linked user account.
     */
    public function suspend($id)
    {
        try {
            $labour = Labour::find($id);

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            DB::transaction(function () use ($labour) {
                $labour->is_active = false;
                $labour->save();

                if (!empty($labour->user_id)) {
                    $user = \App\Models\User::find($labour->user_id);
                    if ($user) {
                        $user->is_active = false;
                        $user->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Labour account suspended successfully.'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to suspend labour account', [], 0, $e);
        }
    }

    /**
     * Super admin: activate a labour and linked user account.
     */
    public function activate($id)
    {
        try {
            $labour = Labour::find($id);

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            DB::transaction(function () use ($labour) {
                $labour->is_active = true;
                $labour->save();

                if (!empty($labour->user_id)) {
                    $user = \App\Models\User::find($labour->user_id);
                    if ($user) {
                        $user->is_active = true;
                        $user->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Labour account activated successfully.'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to activate labour account', [], 0, $e);
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $perPage = $request->get('per_page', 15);
            // Get labours for the authenticated user's company
            $items = $this->labourService->getPaginated($perPage, ['current_employer_id' => $company->id]);

            $data = collect($items->items())->map(function ($item) {
                $itemArray = $item->toArray();
                $itemArray['full_name'] = trim($item->first_name . ' ' . ($item->last_name ?? ''));
                $itemArray['employee_id'] = $item->employee_id ?? 'EMP' . $item->id;
                return $itemArray;
            });

            return response()->json([
                'data' => $data,
                'meta' => [
                    'current_page' => $items->currentPage(),
                    'per_page' => $items->perPage(),
                    'total' => $items->total(),
                ]
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labours', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'aadhaar_number' => 'required|string|size:12|unique:labours,aadhaar_number',
            'pan_number' => 'required|string|size:10|unique:labours,pan_number',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'date_of_birth' => 'nullable|date|before:today',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'bank_account_number' => 'nullable|string|max:20',
            'bank_ifsc_code' => 'nullable|string|max:11',
            'bank_name' => 'nullable|string|max:100',
            'daily_wage_rate' => 'nullable|numeric|min:0',
            'skills' => 'nullable|string',
            'experience' => 'nullable|string|max:255',
            'is_active' => 'boolean'
        ]);

        try {
            $data = $request->all();
            $data['current_employer_id'] = $company->id;

            // Create a user account for the labour
            $user = \App\Models\User::create([
                'name' => $data['full_name'],
                'email' => $data['email'],
                'password' => bcrypt('password123'), // Default password
                'role' => 'labour'
            ]);

            $data['user_id'] = $user->id;

            // Split full_name into first_name and last_name
            $nameParts = explode(' ', $data['full_name'], 2);
            $data['first_name'] = $nameParts[0];
            $data['last_name'] = $nameParts[1] ?? null;
            unset($data['full_name']);

            // Map field names to match model
            if (isset($data['aadhaar_number'])) {
                $data['aadhaar_number'] = $data['aadhaar_number'];
            }
            if (isset($data['bank_ifsc_code'])) {
                $data['bank_ifsc_code'] = $data['bank_ifsc_code'];
            }

            $item = $this->labourService->create($data);

            $data = $item->toArray();
            $data['full_name'] = trim($item->first_name . ' ' . ($item->last_name ?? ''));
            $data['employee_id'] = $item->employee_id ?? 'EMP' . $item->id;

            return response()->json([
                'success' => true,
                'data' => $data
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create labour', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $item = $this->labourService->findById($id);

            if (!$item || $item->current_employer_id !== $company->id) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            return new LabourResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        // First, find the labour to get the user_id for proper validation
        $item = $this->labourService->findById($id);

        if (!$item || $item->current_employer_id !== $company->id) {
            // Check if labour exists but belongs to another company
            if ($item && $item->current_employer_id !== $company->id) {
                return response()->json(['message' => 'Access denied'], 403);
            }
            return response()->json(['message' => 'Labour not found'], 404);
        }

        $request->validate([
            'first_name' => 'sometimes|required|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'email' => 'sometimes|required|email|unique:users,email,' . $item->user_id,
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date|before:today',
            'aadhaar_number' => 'nullable|string|size:12|unique:labours,aadhaar_number,' . $id,
            'pan_number' => 'nullable|string|size:10|unique:labours,pan_number,' . $id,
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:10',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'bank_account_number' => 'nullable|string|max:20',
            'bank_ifsc_code' => 'nullable|string|max:11',
            'bank_name' => 'nullable|string|max:100',
            'daily_wage_rate' => 'nullable|numeric|min:0',
            'designation' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:255',
            'experience' => 'nullable|string|max:255',
            'skills' => 'nullable|string',
            'is_active' => 'nullable|boolean'
        ]);

        try {
            $updateData = $request->all();

            $updatedItem = $this->labourService->update($id, $updateData);

            $data = $updatedItem->toArray();
            $data['full_name'] = trim($updatedItem->first_name . ' ' . ($updatedItem->last_name ?? ''));
            $data['employee_id'] = $updatedItem->employee_id ?? 'EMP' . $updatedItem->id;

            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update labour', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $item = $this->labourService->findById($id);

            if (!$item || $item->current_employer_id !== $company->id) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $deleted = $this->labourService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            return response()->json(['message' => 'Labour deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete labour', [], 0, $e);
        }
    }

    /**
     * Get authenticated labour's profile
     */
    public function getProfile()
    {
        try {
            $user = auth()->user();

            if (!$user || !$user->labour) {
                return response()->json(['message' => 'Labour profile not found'], 404);
            }

            $labour = $user->labour;

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $labour->id,
                    'employee_id' => $labour->employee_id ?? 'EMP' . $labour->id,
                    'full_name' => trim($labour->first_name . ' ' . ($labour->last_name ?? '')),
                    'first_name' => $labour->first_name,
                    'last_name' => $labour->last_name,
                    'email' => $user->email,
                    'phone' => $labour->phone,
                    'date_of_birth' => $labour->date_of_birth,
                    'gender' => $labour->gender,
                    'address' => $labour->address,
                    'city' => $labour->city,
                    'state' => $labour->state,
                    'pincode' => $labour->pincode,
                    'designation' => $labour->designation,
                    'department' => $labour->department,
                    'basic_salary' => $labour->basic_salary,
                    'bank_account_number' => $labour->bank_account_number ? '****' . substr($labour->bank_account_number, -4) : null,
                    'bank_name' => $labour->bank_name,
                    'ifsc_code' => $labour->ifsc_code,
                    'aadhar_number' => $labour->aadhar_number ? '****' . substr($labour->aadhar_number, -4) : null,
                    'pan_number' => $labour->pan_number,
                    'joining_date' => $labour->joining_date,
                    'status' => $labour->status,
                    'current_employer_id' => $labour->current_employer_id,
                    'created_at' => $labour->created_at,
                    'updated_at' => $labour->updated_at,
                ]
            ], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour profile', [], 0, $e);
        }
    }

    /**
     * Update authenticated labour's profile
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = auth()->user();

            if (!$user || !$user->labour) {
                return response()->json(['message' => 'Labour profile not found'], 404);
            }

            $labour = $user->labour;

            $request->validate([
                'phone' => 'nullable|string|min:10|max:15',
                'address' => 'nullable|string|max:255',
                'city' => 'nullable|string|max:100',
                'state' => 'nullable|string|max:100',
                'pincode' => 'nullable|string|size:6',
                'bank_account_number' => 'nullable|string|min:9|max:18',
                'bank_name' => 'nullable|string|max:100',
                'ifsc_code' => 'nullable|string|size:11',
            ]);

            $updateData = $request->only([
                'phone',
                'address',
                'city',
                'state',
                'pincode',
                'bank_account_number',
                'bank_name',
                'ifsc_code'
            ]);

            $updatedLabour = $this->labourService->update($labour->id, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => $updatedLabour
            ], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update labour profile', [], 0, $e);
        }
    }

    /**
     * Get comprehensive labour profile with all related data
     */
    public function getLabourProfile($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $labourData = $this->labourService->getLabourProfileWithAllData($id, $company->id);

            if (!$labourData) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $labourData
            ], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour profile', [], 0, $e);
        }
    }

    /**
     * Get advance balance history for a labour
     */
    public function getAdvanceBalances($id, Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            // Verify labour belongs to company
            $labour = \App\Models\Labour::where('id', $id)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $perPage = $request->get('per_page', 12);

            $balances = \App\Models\LabourAdvanceBalance::byLabour($id)
                ->byCompany($company->id)
                ->orderBy('balance_month', 'desc')
                ->paginate($perPage);

            return response()->json([
                'success' => true,
                'data' => $balances->items(),
                'meta' => [
                    'current_page' => $balances->currentPage(),
                    'per_page' => $balances->perPage(),
                    'total' => $balances->total(),
                    'last_page' => $balances->lastPage(),
                ],
                'summary' => [
                    'current_outstanding' => \App\Models\LabourAdvanceBalance::getOutstandingBalance($id, date('Y-m')),
                    'total_advance_taken' => $balances->sum('advance_taken'),
                    'total_advance_repaid' => $balances->sum('advance_repaid'),
                ]
            ], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve advance balances', [], 0, $e);
        }
    }

    /**
     * Generate monthly PDF report for a labour
     */
    public function generateMonthlyReport($id, Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'month' => 'required|date_format:Y-m'
        ]);

        try {
            $labour = $this->labourService->findById($id);

            if (!$labour || $labour->current_employer_id !== $company->id) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $month = $request->input('month');
            $reportData = $this->labourService->generateMonthlyReportData($labour, $company, $month);

            $pdf = \PDF::loadView('reports.labour-monthly', [
                'company' => $company,
                'labour' => $labour,
                'reportData' => $reportData,
                'month' => $month
            ]);

            $filename = 'labour-report-' . $labour->full_name . '-' . $month . '.pdf';

            return $pdf->download($filename);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to generate monthly report', [], 0, $e);
        }
    }
}
