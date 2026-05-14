<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\LeaveRequestServiceInterface;
use App\Http\Resources\LeaveRequestResource;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class LeaveRequestController extends Controller
{
    protected $leaveRequestService;

    public function __construct(LeaveRequestServiceInterface $leaveRequestService)
    {
        $this->leaveRequestService = $leaveRequestService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);

            // Check if this is a company or labour route
            $routeName = $request->route()->getName();
            if (str_contains($routeName, 'labour.')) {
                // Filter by authenticated labour
                $user = $request->user();
                $labour = $user->labour;
                $query = LeaveRequest::where('labour_id', $labour->id);
            } elseif (str_contains($routeName, 'company.')) {
                // Filter by authenticated user's company
                $user = $request->user();
                $company = $user->company;
                if (!$company) {
                    return response()->json(['message' => 'You are not associated with any company'], 403);
                }
                $query = LeaveRequest::where('company_id', $company->id);
            } else {
                // Fallback - return all (shouldn't happen)
                $query = LeaveRequest::query();
            }

            $items = $query->with(['labour.user'])->paginate($perPage);

            return LeaveRequestResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve leave requests', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = $request->user();
        $routeName = $request->route()->getName();

        // Determine if this is a company admin or labour creating the request
        $isCompanyRoute = str_contains($routeName, 'company.');
        $isLabourRoute = str_contains($routeName, 'labour.');

        if ($isCompanyRoute) {
            // Company admin creating leave request for a labour
            $request->validate([
                'labour_id' => 'required|exists:labours,id',
                'leave_type' => 'required|string|in:sick_leave,casual_leave,annual_leave,maternity_leave,paternity_leave,emergency_leave,unpaid_leave',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'total_days' => 'required|integer|min:1|max:30',
                'reason' => 'required|string|max:500',
                // Temporarily remove contact fields until migration is run
                // 'contact_number' => 'nullable|string|max:15',
                // 'emergency_contact' => 'nullable|string|max:255',
            ]);

            // Check if user has a company
            $company = $user->company;
            if (!$company) {
                return response()->json(['message' => 'You are not associated with any company'], 403);
            }

            // Verify the labour belongs to the company
            $labour = \App\Models\Labour::where('id', $request->labour_id)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found in your company'], 404);
            }

            $data = $request->all();
            $data['company_id'] = $company->id;
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        } elseif ($isLabourRoute) {
            // Labour creating their own leave request
            $request->validate([
                'leave_type' => 'required|string|in:sick_leave,casual_leave,annual_leave,maternity_leave,paternity_leave,emergency_leave,unpaid_leave',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'total_days' => 'required|integer|min:1|max:30',
                'reason' => 'required|string|max:500',
                'contact_number' => 'nullable|string|max:15',
                'emergency_contact' => 'nullable|string|max:255',
            ]);

            $labour = $user->labour;
            $data = $request->all();
            $data['company_id'] = $labour->current_employer_id;
            $data['labour_id'] = $labour->id;
            $data['status'] = 'pending'; // Labour requests are always pending initially

        } else {
            // Fallback validation (shouldn't happen)
            $request->validate([
                'company_id' => 'required|exists:companies,id',
                'labour_id' => 'required|exists:labours,id',
                'leave_type' => 'required|string|in:sick_leave,casual_leave,annual_leave,maternity_leave,paternity_leave,emergency_leave,unpaid_leave',
                'start_date' => 'required|date|after_or_equal:today',
                'end_date' => 'required|date|after_or_equal:start_date',
                'total_days' => 'required|integer|min:1|max:30',
                'reason' => 'required|string|max:500',
                'contact_number' => 'nullable|string|max:15',
                'emergency_contact' => 'nullable|string|max:255',
                'status' => 'sometimes|string|in:pending,approved,rejected',
            ]);
            $data = $request->all();
        }

        try {
            $item = $this->leaveRequestService->create($data);

            return (new LeaveRequestResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create leave request', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->leaveRequestService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'LeaveRequest not found'], 404);
            }

            return new LeaveRequestResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve leave request', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->leaveRequestService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'LeaveRequest not found'], 404);
            }

            return new LeaveRequestResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update leave request', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->leaveRequestService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'LeaveRequest not found'], 404);
            }

            return response()->json(['message' => 'LeaveRequest deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete leave request', [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Approve a leave request
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $leaveRequest = $this->leaveRequestService->findById($id);

            if (!$leaveRequest || $leaveRequest->company_id !== $company->id) {
                return response()->json(['message' => 'Leave request not found'], 404);
            }

            if ($leaveRequest->status !== 'pending') {
                return response()->json(['message' => 'Only pending leave requests can be approved'], 400);
            }

            $approvedRequest = $this->leaveRequestService->approveRequest($id, $user->id, [
                'notes' => $request->notes,
            ]);

            return response()->json([
                'message' => 'Leave request approved successfully',
                'data' => new LeaveRequestResource($approvedRequest),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to approve leave request: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Reject a leave request
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $leaveRequest = $this->leaveRequestService->findById($id);

            if (!$leaveRequest || $leaveRequest->company_id !== $company->id) {
                return response()->json(['message' => 'Leave request not found'], 404);
            }

            if ($leaveRequest->status !== 'pending') {
                return response()->json(['message' => 'Only pending leave requests can be rejected'], 400);
            }

            $rejectedRequest = $this->leaveRequestService->rejectRequest($id, $user->id, $request->reason);

            return response()->json([
                'message' => 'Leave request rejected successfully',
                'data' => new LeaveRequestResource($rejectedRequest),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to reject leave request: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get leave balance for a labour
     */
    public function getBalance(Request $request, $labourId)
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            // Verify labour belongs to company
            $labour = \App\Models\Labour::where('id', $labourId)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found in your company'], 404);
            }

            $year = $request->get('year', now()->year);
            $balance = $this->leaveRequestService->getLeaveBalance($labourId, $year);

            return response()->json([
                'labour_id' => $labourId,
                'year' => $year,
                'balance' => $balance,
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get leave balance: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get leave statistics for a company
     */
    public function getStatistics(Request $request)
    {
        try {
            $user = $request->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $year = $request->get('year', now()->year);
            $statistics = $this->leaveRequestService->getLeaveStatistics($company->id, $year);

            return response()->json($statistics);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get leave statistics: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get pending leave requests for a company
     */
    public function getPending()
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $pendingRequests = $this->leaveRequestService->getPendingRequests($company->id);

            return LeaveRequestResource::collection($pendingRequests);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get pending leave requests: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }
}
