<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\SalaryAllowanceServiceInterface;
use App\Http\Resources\SalaryAllowanceResource;
use App\Models\SalaryAllowance;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Auth;

class SalaryAllowanceController extends Controller
{
    protected $salaryAllowanceService;

    public function __construct(SalaryAllowanceServiceInterface $salaryAllowanceService)
    {
        $this->salaryAllowanceService = $salaryAllowanceService;
    }

    /**
     * Display a listing of salary allowances.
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
                    return SalaryAllowanceResource::collection(collect([]));
                }
            }

            $items = $this->salaryAllowanceService->getPaginated($perPage, $conditions);

            return SalaryAllowanceResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salary allowances', [], 0, $e);
        }
    }

    /**
     * Store a newly created salary allowance.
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

            $item = $this->salaryAllowanceService->create($data);

            return (new SalaryAllowanceResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create salary allowance', [], 0, $e);
        }
    }

    /**
     * Display the specified salary allowance.
     */
    public function show($id)
    {
        try {
            $item = $this->salaryAllowanceService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary allowance not found'], 404);
            }

            // Check if user has access to this allowance
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            return new SalaryAllowanceResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salary allowance', [], 0, $e);
        }
    }

    /**
     * Update the specified salary allowance.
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
            $item = $this->salaryAllowanceService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary allowance not found'], 404);
            }

            // Check if user has access to this allowance
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $data = $request->all();

            $item = $this->salaryAllowanceService->update($id, $data);

            return new SalaryAllowanceResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update salary allowance', [], 0, $e);
        }
    }

    /**
     * Remove the specified salary allowance from storage.
     */
    public function destroy($id)
    {
        try {
            $item = $this->salaryAllowanceService->find($id);

            if (!$item) {
                return response()->json(['message' => 'Salary allowance not found'], 404);
            }

            // Check if user has access to this allowance
            $user = Auth::user();
            if ($user->hasRole('company') && $item->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $deleted = $this->salaryAllowanceService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Salary allowance not found'], 404);
            }

            return response()->json(['message' => 'Salary allowance deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete salary allowance', [], 0, $e);
        }
    }
}
