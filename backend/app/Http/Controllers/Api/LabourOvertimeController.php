<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\LabourOvertimeServiceInterface;
use App\Http\Resources\LabourOvertimeResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class LabourOvertimeController extends Controller
{
    protected $labourOvertimeService;

    public function __construct(LabourOvertimeServiceInterface $labourOvertimeService)
    {
        $this->labourOvertimeService = $labourOvertimeService;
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

            $items = $this->labourOvertimeService->getPaginated($perPage, $conditions);

            return LabourOvertimeResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour overtimes', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'company_id' => 'required|exists:companies,id',
            'labour_id' => 'required|exists:labours,id',
            'attendance_id' => 'nullable|exists:attendances,id',
            'overtime_date' => 'required|date',
            'overtime_hours' => 'required|numeric|min:0',
            'hourly_rate' => 'required|numeric|min:0',
            'overtime_amount' => 'required|numeric|min:0',
            'overtime_multiplier' => 'nullable|numeric|min:0',
            'overtime_type' => 'nullable|in:regular,holiday,weekend,night_shift',
            'status' => 'nullable|in:pending,approved,paid,rejected',
            'description' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $data = $request->all();
            $item = $this->labourOvertimeService->create($data);

            return (new LabourOvertimeResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw  $e;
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
            $item = $this->labourOvertimeService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourOvertime not found'], 404);
            }

            return new LabourOvertimeResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour overtime', [], 0, $e);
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
            $item = $this->labourOvertimeService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourOvertime not found'], 404);
            }

            $data = $request->all();
            $updatedItem = $this->labourOvertimeService->update($id, $data);

            return new LabourOvertimeResource($updatedItem);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update labour overtime', [], 0, $e);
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
            $item = $this->labourOvertimeService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'LabourOvertime not found'], 404);
            }

            $deleted = $this->labourOvertimeService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'LabourOvertime not found'], 404);
            }

            return response()->json(['message' => 'LabourOvertime deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete labour overtime', [], 0, $e);
        }
    }
}
