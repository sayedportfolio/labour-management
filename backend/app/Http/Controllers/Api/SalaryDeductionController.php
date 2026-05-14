<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\SalaryDeductionServiceInterface;
use App\Http\Resources\SalaryDeductionResource;
use App\Models\SalaryDeduction;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Auth;

class SalaryDeductionController extends Controller
{
    protected $salaryDeductionService;

    public function __construct(SalaryDeductionServiceInterface $salaryDeductionService)
    {
        $this->salaryDeductionService = $salaryDeductionService;
    }

    /**
     * Display a listing of salary deductions.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $conditions = [];

            $user = Auth::user();
            if ($user->hasRole('company')) {
                $company = $user->company;
                if ($company) {
                    $conditions['company_id'] = $company->id;
                } else {
                    return SalaryDeductionResource::collection(collect([]));
                }
            }

            $items = $this->salaryDeductionService->getPaginated($perPage, $conditions);

            return SalaryDeductionResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salary deductions', [], 0, $e);
        }
    }

    /**
     * Store a newly created salary deduction.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:fixed,percentage',
            'amount' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean'
        ]);

        try {
            $user = Auth::user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $data = $request->all();
            $data['company_id'] = $company->id;

            $item = $this->salaryDeductionService->create($data);

            return (new SalaryDeductionResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create salary deduction', [], 0, $e);
        }
    }

    /**
     * Display the specified salary deduction.
     */
    public function show($id)
    {
        try {
            $item = $this->salaryDeductionService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary deduction not found'], 404);
            }

            // Check if user has access to this deduction
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return new SalaryDeductionResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salary deduction', [], 0, $e);
        }
    }

    /**
     * Update the specified salary deduction.
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'type' => 'sometimes|required|in:fixed,percentage',
            'amount' => 'sometimes|required|numeric|min:0',
            'description' => 'nullable|string|max:1000',
            'is_active' => 'boolean'
        ]);

        try {
            $item = $this->salaryDeductionService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary deduction not found'], 404);
            }

            // Check if user has access to this deduction
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $data = $request->all();

            $item = $this->salaryDeductionService->update($id, $data);

            return new SalaryDeductionResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update salary deduction', [], 0, $e);
        }
    }

    /**
     * Remove the specified salary deduction from storage.
     */
    public function destroy($id)
    {
        try {
            $item = $this->salaryDeductionService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary deduction not found'], 404);
            }

            // Check if user has access to this deduction
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $deleted = $this->salaryDeductionService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Salary deduction not found'], 404);
            }

            return response()->json(['message' => 'Salary deduction deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete salary deduction', [], 0, $e);
        }
    }
}
