<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\LabourAdvanceServiceInterface;
use App\Http\Resources\LabourAdvanceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class LabourAdvanceController extends Controller
{
    protected $labourAdvanceService;

    public function __construct(LabourAdvanceServiceInterface $labourAdvanceService)
    {
        $this->labourAdvanceService = $labourAdvanceService;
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
            $conditions = ['company_id' => $company->id];

            // Add labour_id filtering if provided
            if ($request->has('labour_id') && !empty($request->labour_id)) {
                $conditions['labour_id'] = $request->labour_id;
            }

            $items = $this->labourAdvanceService->getPaginated($perPage, $conditions);

            return LabourAdvanceResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour advances', [], 0, $e);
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
            'labour_id' => 'required|exists:labours,id',
            'advance_amount' => 'required|numeric|min:0',
            'total_installments' => 'nullable|integer|min:1|max:24',
            'advance_date' => 'required|date',
            'purpose' => 'nullable|string|max:500',
        ]);

        try {
            // Verify labour belongs to company
            $labour = \App\Models\Labour::where('id', $request->labour_id)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $data = $request->all();
            $data['company_id'] = $company->id;

            // Set default values if not provided
            if (!isset($data['total_installments'])) {
                $data['total_installments'] = 1; // Default to 1 installment
            }

            $data['remaining_installments'] = $data['total_installments'];
            $data['remaining_balance'] = $data['advance_amount'];
            $data['installment_amount'] = $data['advance_amount'] / $data['total_installments'];

            $item = $this->labourAdvanceService->create($data);

            return (new LabourAdvanceResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create labour advance', [], 0, $e);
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
            $item = $this->labourAdvanceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourAdvance not found'], 404);
            }

            return new LabourAdvanceResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour advance', [], 0, $e);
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

        try {
            $item = $this->labourAdvanceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourAdvance not found'], 404);
            }

            $data = $request->all();
            $updatedItem = $this->labourAdvanceService->update($id, $data);

            return new LabourAdvanceResource($updatedItem);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update labour advance', [], 0, $e);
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
            $item = $this->labourAdvanceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourAdvance not found'], 404);
            }

            $deleted = $this->labourAdvanceService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'LabourAdvance not found'], 404);
            }

            return response()->json(['message' => 'LabourAdvance deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete labour advance', [], 0, $e);
        }
    }

    /**
     * Approve an advance request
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

            $advance = $this->labourAdvanceService->findById($id);

            if (!$advance || $advance->company_id !== $company->id) {
                return response()->json(['message' => 'Advance not found'], 404);
            }

            if ($advance->status !== 'pending') {
                return response()->json(['message' => 'Only pending advance requests can be approved'], 400);
            }

            $approvedAdvance = $this->labourAdvanceService->approveAdvance($id, $user->id, [
                'notes' => $request->notes,
            ]);

            return response()->json([
                'message' => 'Advance approved successfully',
                'data' => new LabourAdvanceResource($approvedAdvance),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to approve advance: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Reject an advance request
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

            $advance = $this->labourAdvanceService->findById($id);

            if (!$advance || $advance->company_id !== $company->id) {
                return response()->json(['message' => 'Advance not found'], 404);
            }

            if ($advance->status !== 'pending') {
                return response()->json(['message' => 'Only pending advance requests can be rejected'], 400);
            }

            $rejectedAdvance = $this->labourAdvanceService->rejectAdvance($id, $user->id, $request->reason);

            return response()->json([
                'message' => 'Advance rejected successfully',
                'data' => new LabourAdvanceResource($rejectedAdvance),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to reject advance: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get pending advance requests
     */
    public function getPending()
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $pendingAdvances = $this->labourAdvanceService->getPendingAdvances($company->id);

            return LabourAdvanceResource::collection($pendingAdvances);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get pending advances: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Get advance statistics
     */
    public function getStatistics()
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $statistics = $this->labourAdvanceService->getAdvanceStatistics($company->id);

            return response()->json($statistics);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get advance statistics: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }
}
