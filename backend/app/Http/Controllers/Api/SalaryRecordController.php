<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\SalaryRecordServiceInterface;
use App\Http\Resources\SalaryRecordResource;
use App\Services\SalarySlipService;
use App\Models\SalaryRecord;
use App\Models\Company;
use App\Models\Labour;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class SalaryRecordController extends Controller
{
    protected $salaryRecordService;

    public function __construct(SalaryRecordServiceInterface $salaryRecordService)
    {
        $this->salaryRecordService = $salaryRecordService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', SalaryRecord::class);

        try {
            $perPage = $request->get('per_page', 15);

            // Filter by company if user is a company admin
            $conditions = [];
            $user = auth()->user();

            if ($user->hasRole('company')) {
                $company = $user->company;
                if ($company) {
                    $conditions['company_id'] = $company->id;
                } else {
                    // If user has company role but no company assigned, return empty
                    return SalaryRecordResource::collection(collect([]));
                }
            }

            // Add month filter if provided
            if ($request->has('month') && !empty($request->month)) {
                $conditions['month'] = $request->month;
            }

            // Add labour filter if provided
            if ($request->has('labour_id') && !empty($request->labour_id)) {
                $conditions['labour_id'] = $request->labour_id;
            }

            $items = $this->salaryRecordService->getPaginated($perPage, $conditions);

            return SalaryRecordResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salaryrecords', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->authorize('create', SalaryRecord::class);

        $request->validate([
            'labour_id' => 'required|exists:labours,id',
            'salary_month' => 'required|string', // YYYY-MM format from frontend
            'basic_salary' => 'required|numeric|min:0',
            'allowances' => 'nullable|array',
            'deductions' => 'nullable|array',
            'gross_salary' => 'nullable|numeric|min:0',
            'total_deductions' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'payment_status' => 'nullable|in:pending,processing,paid,failed',
            'payment_date' => 'nullable|date',
            'payment_method' => 'nullable|string|max:50',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            $data = $request->all();
            $user = auth()->user();
            if (!$user->company) {
                return response()->json(['message' => 'Company not found for user'], 404);
            }
            $data['company_id'] = $user->company->id; // Set the company from authenticated user
            $item = $this->salaryRecordService->create($data);

            return (new SalaryRecordResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create salaryrecord', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $item = $this->salaryRecordService->findById($id);

        if (!$item) {
            return response()->json(['message' => 'SalaryRecord not found'], 404);
        }

        $this->authorize('view', $item);

        try {
            return new SalaryRecordResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve salaryrecord', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $item = $this->salaryRecordService->findById($id);

        if (!$item) {
            return response()->json(['message' => 'SalaryRecord not found'], 404);
        }

        $this->authorize('update', $item);

        try {
            $data = $request->all();
            $item = $this->salaryRecordService->update($id, $data);

            return new SalaryRecordResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update salaryrecord', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $item = $this->salaryRecordService->findById($id);

        if (!$item) {
            return response()->json(['message' => 'SalaryRecord not found'], 404);
        }

        $this->authorize('delete', $item);

        try {
            $deleted = $this->salaryRecordService->delete($id);

            return response()->json(['message' => 'SalaryRecord deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete salaryrecord', [], 0, $e);
        }
    }

    /**
     * Get salary records for a specific labour
     */
    public function getLabourSalaries(Request $request, $labourId)
    {
        $this->authorize('viewAny', SalaryRecord::class);

        try {
            // Verify the labour belongs to the authenticated user's company
            $user = auth()->user();
            $company = $user->company;
            if (!$company) {
                throw new BusinessException('Company not found for user');
            }

            $labour = Labour::where('id', $labourId)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $perPage = $request->get('per_page', 15);

            // Debug: Log the labour_id being queried
            Log::info('getLabourSalaries called', [
                'requested_labour_id' => $labourId,
                'company_id' => $company->id,
                'labour_found' => $labour ? 'yes' : 'no'
            ]);

            $conditions = [
                'labour_id' => $labourId,
                'company_id' => $company->id
            ];

            $items = $this->salaryRecordService->getPaginated($perPage, $conditions);

            // Debug: Log the results
            Log::info('getLabourSalaries results', [
                'total_results' => $items->total(),
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'labour_ids_in_results' => $items->pluck('labour_id')->unique()->toArray()
            ]);

            return SalaryRecordResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour salaries', [], 0, $e);
        }
    }

    /**
     * Process bulk salary for all active labours in a company for a specific month
     */
    public function processBulkSalary(Request $request)
    {
        $this->authorize('create', SalaryRecord::class);

        $request->validate([
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found for user'], 404);
            }

            $yearMonth = $request->input('year_month');

            // Check if salary already processed for this month
            $existingSalaries = $this->salaryRecordService->findWhere([
                'company_id' => $company->id,
                'salary_month' => $yearMonth . '-01'
            ]);

            if ($existingSalaries->isNotEmpty()) {
                return response()->json([
                    'message' => 'Salary already processed for this month',
                    'existing_count' => $existingSalaries->count()
                ], 400);
            }

            $result = $this->salaryRecordService->processBulkSalary(
                $company->id,
                $yearMonth,
                $user->id
            );

            return response()->json([
                'message' => 'Bulk salary processing completed',
                'data' => $result
            ], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process bulk salary', [], 0, $e);
        }
    }

    /**
     * Process salary for a specific labour
     */
    public function processIndividualSalary(Request $request, $labourId)
    {
        $this->authorize('create', SalaryRecord::class);

        $request->validate([
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found for user'], 404);
            }

            // Verify labour belongs to company
            $labour = Labour::where('id', $labourId)
                ->where('current_employer_id', $company->id)
                ->first();

            if (!$labour) {
                return response()->json(['message' => 'Labour not found'], 404);
            }

            $yearMonth = $request->input('year_month');

            // Check if salary already processed for this labour and month
            $existingSalary = $this->salaryRecordService->findWhere([
                'company_id' => $company->id,
                'labour_id' => $labourId,
                'salary_month' => $yearMonth . '-01'
            ]);

            if ($existingSalary->isNotEmpty()) {
                return response()->json([
                    'message' => 'Salary already processed for this labour and month'
                ], 400);
            }

            $salaryRecord = $this->salaryRecordService->processIndividualSalary(
                $labourId,
                $yearMonth,
                $company->id,
                $user->id
            );

            return (new SalaryRecordResource($salaryRecord))
                ->response()
                ->setStatusCode(201);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to process individual salary', [], 0, $e);
        }
    }

    /**
     * Download salary slip PDF for a specific salary record
     */
    public function downloadSalarySlip($id)
    {
        try {
            $salaryRecord = $this->salaryRecordService->findById($id);

            if (!$salaryRecord) {
                return response()->json(['message' => 'Salary record not found'], 404);
            }

            // Verify user has access to this salary record
            $user = auth()->user();
            if ($user->hasRole('company') && $salaryRecord->company_id !== $user->company->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }

            $salarySlipService = new SalarySlipService();
            $filePath = $salarySlipService->generateSalarySlip($salaryRecord);

            if (!Storage::exists($filePath)) {
                return response()->json(['message' => 'Salary slip file not found'], 404);
            }

            return Storage::download($filePath);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to download salary slip', [], 0, $e);
        }
    }

    /**
     * Download master salary slip PDF for all labours in a company for a specific month
     */
    public function downloadMasterSalarySlip(Request $request)
    {
        $request->validate([
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found for user'], 404);
            }

            $yearMonth = $request->input('year_month');

            $salarySlipService = new SalarySlipService();
            $filePath = $salarySlipService->generateMasterSalarySlip($company->id, $yearMonth);

            if (!Storage::exists($filePath)) {
                return response()->json(['message' => 'Master salary slip file not found'], 404);
            }

            return Storage::download($filePath);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to download master salary slip', [], 0, $e);
        }
    }
}
