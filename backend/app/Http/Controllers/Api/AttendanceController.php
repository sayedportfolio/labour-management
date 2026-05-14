<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\AttendanceServiceInterface;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Labour;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Attendance Management Controller
 *
 * Handles all attendance-related operations for companies including:
 * - Daily attendance tracking
 * - Bulk attendance marking
 * - Monthly attendance management
 * - Attendance reporting and summaries
 */
class AttendanceController extends Controller
{
    protected AttendanceServiceInterface $attendanceService;

    public function __construct(AttendanceServiceInterface $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    /**
     * Get authenticated user's company
     */
    private function getAuthenticatedCompany(): Company
    {
        $user = Auth::user();
        if (!$user) {
            abort(401, 'User not authenticated');
        }

        $company = Company::where('user_id', $user->id)->first();
        if (!$company) {
            abort(404, 'Company not found for user');
        }

        return $company;
    }

    /**
     * Display attendance records for a specific date
     *
     * Returns attendance data for all labours in the company for the selected date.
     * Labours without attendance records show as "not_marked".
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'date' => 'nullable|date',
                'labour_id' => 'nullable|integer|exists:labours,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $user = Auth::user();
            $selectedDate = $request->get('date', now()->toDateString());

            // Check if user is a company admin or labour
            if ($user->hasRole('company')) {
                $company = $this->getAuthenticatedCompany();
                $labourFilter = $request->get('labour_id');

                // Get labours for the company
                $laboursQuery = Labour::where('current_employer_id', $company->id)
                    ->orderBy('first_name')
                    ->orderBy('last_name');

                if ($labourFilter) {
                    $laboursQuery->where('id', $labourFilter);
                }

                $labours = $laboursQuery->get();

                if ($labours->isEmpty()) {
                    return response()->json([
                        'success' => true,
                        'data' => [],
                        'message' => 'No labours found'
                    ]);
                }

                // Get existing attendance records
                $attendanceRecords = Attendance::where('company_id', $company->id)
                    ->where('attendance_date', $selectedDate)
                    ->whereIn('labour_id', $labours->pluck('id'))
                    ->with('labour:id,first_name,last_name')
                    ->get()
                    ->keyBy('labour_id');

                // Create attendance data for each labour
                $attendanceData = $labours->map(function ($labour) use ($attendanceRecords, $company, $selectedDate) {
                    $attendance = $attendanceRecords->get($labour->id);

                    if ($attendance) {
                        return $attendance;
                    }

                    // Create placeholder for labour without attendance
                    return new Attendance([
                        'id' => null,
                        'company_id' => $company->id,
                        'labour_id' => $labour->id,
                        'attendance_date' => $selectedDate,
                        'status' => 'not_marked',
                        'check_in_time' => null,
                        'check_out_time' => null,
                        'working_hours' => 0,
                        'overtime_hours' => 0,
                        'notes' => null,
                        'labour' => $labour->only(['id', 'first_name', 'last_name'])
                    ]);
                });

                return response()->json([
                    'success' => true,
                    'data' => AttendanceResource::collection($attendanceData),
                    'meta' => [
                        'date' => $selectedDate,
                        'total_labours' => $labours->count(),
                        'marked_attendance' => $attendanceRecords->count()
                    ]
                ]);
            } elseif ($user->hasRole('labour')) {
                // Labour user can only view their own attendance
                $labour = Labour::where('user_id', $user->id)->first();

                if (!$labour) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Labour profile not found'
                    ], 404);
                }

                // Get attendance records for the labour
                $attendanceRecords = Attendance::where('labour_id', $labour->id)
                    ->where('attendance_date', $selectedDate)
                    ->with('labour:id,first_name,last_name')
                    ->get();

                return response()->json([
                    'success' => true,
                    'data' => AttendanceResource::collection($attendanceRecords),
                    'meta' => [
                        'date' => $selectedDate,
                        'total_labours' => 1,
                        'marked_attendance' => $attendanceRecords->count()
                    ]
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access'
                ], 403);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve attendance data',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'labour_id' => 'required|integer|exists:labours,id',
            'attendance_date' => 'required|date',
            'status' => ['required', Rule::in(['present', 'absent', 'half_day'])],
            'check_in_time' => 'nullable|date_format:H:i:s',
            'check_out_time' => 'nullable|date_format:H:i:s',
            'working_hours' => 'nullable|numeric|min:0|max:24',
            'overtime_hours' => 'nullable|numeric|min:0|max:24',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            // Verify labour belongs to company
            $labour = Labour::where('id', $request->labour_id)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json([
                    'success' => false,
                    'message' => 'Labour not found or does not belong to your company'
                ], 404);
            }

            $attendance = $this->attendanceService->markIndividualAttendance(
                $company->id,
                $request->labour_id,
                $request->attendance_date,
                $request->only(['status', 'check_in_time', 'check_out_time', 'working_hours', 'overtime_hours', 'notes'])
            );

            return response()->json([
                'success' => true,
                'message' => 'Attendance marked successfully',
                'data' => new AttendanceResource($attendance->load('labour:id,first_name,last_name'))
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark attendance',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Mark individual attendance for a labour
     */
    public function markIndividualAttendance(Request $request, int $labourId): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'attendance_date' => 'required|date',
            'status' => ['required', Rule::in(['present', 'absent', 'half_day'])],
            'check_in_time' => 'nullable|date_format:H:i:s',
            'check_out_time' => 'nullable|date_format:H:i:s',
            'working_hours' => 'nullable|numeric|min:0|max:24',
            'overtime_hours' => 'nullable|numeric|min:0|max:24',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            // Verify labour belongs to company
            $labour = Labour::where('id', $labourId)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json([
                    'success' => false,
                    'message' => 'Labour not found or does not belong to your company'
                ], 404);
            }

            $attendance = $this->attendanceService->markIndividualAttendance(
                $company->id,
                $labourId,
                $request->attendance_date,
                $request->only(['status', 'check_in_time', 'check_out_time', 'working_hours', 'overtime_hours', 'notes'])
            );

            return response()->json([
                'success' => true,
                'message' => 'Attendance marked successfully',
                'data' => new AttendanceResource($attendance->load('labour:id,first_name,last_name'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to mark attendance',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Bulk mark attendance for multiple labours
     */
    public function bulkMarkAttendance(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'attendance_date' => 'required|date',
            'labour_ids' => 'required|array|min:1',
            'labour_ids.*' => 'integer|exists:labours,id',
            'status' => ['required', Rule::in(['present', 'absent', 'half_day'])],
            'check_in_time' => 'nullable|date_format:H:i:s',
            'check_out_time' => 'nullable|date_format:H:i:s',
            'working_hours' => 'nullable|numeric|min:0|max:24',
            'overtime_hours' => 'nullable|numeric|min:0|max:24',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            // Verify all labours belong to company
            $validLabours = Labour::where('current_employer_id', $company->id)
                ->whereIn('id', $request->labour_ids)
                ->pluck('id')
                ->toArray();

            $invalidLabours = array_diff($request->labour_ids, $validLabours);
            if (!empty($invalidLabours)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Some labours do not belong to your company',
                    'invalid_labour_ids' => array_values($invalidLabours)
                ], 400);
            }

            // Prepare attendance data for each labour
            $attendanceData = array_map(function ($labourId) use ($request) {
                return [
                    'labour_id' => $labourId,
                    'status' => $request->status,
                    'check_in_time' => $request->check_in_time,
                    'check_out_time' => $request->check_out_time,
                    'working_hours' => $request->working_hours ?? ($request->status === 'present' ? 8 : 0),
                    'overtime_hours' => $request->overtime_hours ?? 0,
                    'notes' => $request->notes
                ];
            }, $request->labour_ids);

            $result = $this->attendanceService->bulkMarkAttendance(
                $company->id,
                $request->attendance_date,
                $attendanceData
            );

            return response()->json([
                'success' => true,
                'message' => 'Bulk attendance marked successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process bulk attendance',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Bulk mark monthly attendance for multiple labours
     */
    public function bulkMarkMonthlyAttendance(Request $request): JsonResponse
    {
        try {
            // Get authenticated company first
            $company = $this->getAuthenticatedCompany();

            // Validate request data
            $validator = Validator::make($request->all(), [
                'year_month' => 'required|regex:/^\d{4}-\d{2}$/',
                'labour_attendance_data' => 'required|array|min:1',
                'labour_attendance_data.*.labour_id' => 'required|integer',
                'labour_attendance_data.*.status' => ['required', Rule::in(['present', 'absent', 'half_day'])],
                'labour_attendance_data.*.working_hours' => 'nullable|numeric|min:0|max:24',
                'labour_attendance_data.*.overtime_hours' => 'nullable|numeric|min:0|max:24',
                'labour_attendance_data.*.notes' => 'nullable|string|max:500'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Verify all labours belong to company
            $labourIds = array_column($request->labour_attendance_data, 'labour_id');
            $validLabours = Labour::where('current_employer_id', $company->id)
                ->whereIn('id', $labourIds)
                ->pluck('id')
                ->toArray();

            $invalidLabours = array_diff($labourIds, $validLabours);
            if (!empty($invalidLabours)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Some labours do not belong to your company',
                    'invalid_labour_ids' => array_values($invalidLabours)
                ], 400);
            }

            $result = $this->attendanceService->bulkMarkMonthlyAttendance(
                $company->id,
                $request->year_month,
                $request->labour_attendance_data
            );

            return response()->json([
                'success' => true,
                'message' => 'Monthly attendance marked successfully',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            Log::error('Monthly attendance error', [
                'error' => $e->getMessage(),
                'request_data' => $request->all(),
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to process monthly attendance',
                'error' => config('app.debug') ? $e->getMessage() : 'Internal server error'
            ], 500);
        }
    }

    /**
     * Get attendance summary for a specific date
     */
    public function getAttendanceSummary(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            $summary = $this->attendanceService->getAttendanceSummary($company->id, $request->date);

            // Add total labours count
            $totalLabours = Labour::where('current_employer_id', $company->id)->count();
            $summary['total_labours'] = $totalLabours;

            return response()->json([
                'success' => true,
                'data' => $summary
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get attendance summary',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get monthly attendance summary
     */
    public function getMonthlyAttendanceSummary(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'year_month' => 'required|regex:/^\d{4}-\d{2}$/'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            $summary = $this->attendanceService->getMonthlyAttendanceSummary($company->id, $request->year_month);

            // Add total labours count
            $totalLabours = Labour::where('current_employer_id', $company->id)->count();
            $summary['total_labours'] = $totalLabours;

            return response()->json([
                'success' => true,
                'data' => $summary
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get monthly attendance summary',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Update attendance record
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => ['nullable', Rule::in(['present', 'absent', 'half_day'])],
            'check_in_time' => 'nullable|date_format:H:i:s',
            'check_out_time' => 'nullable|date_format:H:i:s',
            'working_hours' => 'nullable|numeric|min:0|max:24',
            'overtime_hours' => 'nullable|numeric|min:0|max:24',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $company = $this->getAuthenticatedCompany();

            $attendance = Attendance::where('id', $id)
                ->where('company_id', $company->id)
                ->first();

            if (!$attendance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attendance record not found'
                ], 404);
            }

            $updatedAttendance = $this->attendanceService->update($id, $request->only([
                'status',
                'check_in_time',
                'check_out_time',
                'working_hours',
                'overtime_hours',
                'notes'
            ]));

            return response()->json([
                'success' => true,
                'message' => 'Attendance updated successfully',
                'data' => new AttendanceResource($updatedAttendance->load('labour:id,first_name,last_name'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update attendance',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Get attendance records for a specific labour
     */
    public function getLabourAttendance(Request $request, int $labourId): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'from_date' => 'nullable|date',
                'to_date' => 'nullable|date|after_or_equal:from_date'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 422);
            }

            $company = $this->getAuthenticatedCompany();

            // Verify labour belongs to company
            $labour = Labour::where('id', $labourId)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json([
                    'success' => false,
                    'message' => 'Labour not found or does not belong to your company'
                ], 404);
            }

            // Get attendance records with date range
            $query = Attendance::where('labour_id', $labourId)
                ->where('company_id', $company->id);

            if ($request->has('from_date')) {
                $query->where('attendance_date', '>=', $request->from_date);
            }

            if ($request->has('to_date')) {
                $query->where('attendance_date', '<=', $request->to_date);
            }

            $attendanceRecords = $query->orderBy('attendance_date', 'desc')
                ->with('labour:id,first_name,last_name')
                ->get();

            return response()->json([
                'success' => true,
                'data' => AttendanceResource::collection($attendanceRecords),
                'meta' => [
                    'total_records' => $attendanceRecords->count()
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve attendance records',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Delete attendance record
     */
    public function destroy(int $id): JsonResponse
    {
        try {
            $company = $this->getAuthenticatedCompany();

            $attendance = Attendance::where('id', $id)
                ->where('company_id', $company->id)
                ->first();

            if (!$attendance) {
                return response()->json([
                    'success' => false,
                    'message' => 'Attendance record not found'
                ], 404);
            }

            $this->attendanceService->delete($id);

            return response()->json([
                'success' => true,
                'message' => 'Attendance record deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete attendance',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
