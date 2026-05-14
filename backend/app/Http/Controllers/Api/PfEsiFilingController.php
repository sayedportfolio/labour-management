<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\PfEsiFilingServiceInterface;
use App\Http\Resources\PfEsiFilingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class PfEsiFilingController extends Controller
{
    protected $pfEsiFilingService;

    public function __construct(PfEsiFilingServiceInterface $pfEsiFilingService)
    {
        $this->pfEsiFilingService = $pfEsiFilingService;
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

            // Add filters
            if ($request->has('compliance_type') && !empty($request->compliance_type)) {
                $conditions['compliance_type'] = $request->compliance_type;
            }

            if ($request->has('filing_status') && !empty($request->filing_status)) {
                $conditions['filing_status'] = $request->filing_status;
            }

            $items = $this->pfEsiFilingService->getPaginated($perPage, $conditions);

            return PfEsiFilingResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve PF/ESI filings', [], 0, $e);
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
            'compliance_type' => 'required|in:pf,esi',
            'establishment_code' => 'nullable|string|max:50',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after:period_start',
            'total_employees' => 'nullable|integer|min:0',
            'total_contribution' => 'nullable|numeric|min:0',
            'pf_employee_contribution' => 'nullable|numeric|min:0',
            'pf_employer_contribution' => 'nullable|numeric|min:0',
            'esi_employee_contribution' => 'nullable|numeric|min:0',
            'esi_employer_contribution' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'submission_date' => 'nullable|date',
            'filing_status' => 'nullable|in:draft,ready_for_filing,filed,verified',
            'remarks' => 'nullable|string|max:1000',
        ]);

        try {
            $data = $request->all();
            $data['company_id'] = $company->id;
            $data['establishment_code'] = $data['compliance_type'] === 'pf' ? ($company->pf_establishment_code ?? '') : ($company->esi_establishment_code ?? '');
            $data['tan_number'] = $company->tan_number ?? '';
            $data['generated_by'] = auth()->id();

            $item = $this->pfEsiFilingService->create($data);

            return (new PfEsiFilingResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create PF/ESI filing', [], 0, $e);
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
            $item = $this->pfEsiFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            return new PfEsiFilingResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve PF/ESI filing', [], 0, $e);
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
            $item = $this->pfEsiFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            $data = $request->all();
            $updatedItem = $this->pfEsiFilingService->update($id, $data);

            return new PfEsiFilingResource($updatedItem);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update PF/ESI filing', [], 0, $e);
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
            $item = $this->pfEsiFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            $deleted = $this->pfEsiFilingService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            return response()->json(['message' => 'PF/ESI filing deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete PF/ESI filing', [], 0, $e);
        }
    }

    /**
     * Download PF/ESI CSV file for portal upload
     */
    public function downloadCsv($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $pfEsiFiling = $this->pfEsiFilingService->findById($id);

            if (!$pfEsiFiling || $pfEsiFiling->company_id !== $company->id) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            if (!$pfEsiFiling->excel_file_path || !\Illuminate\Support\Facades\Storage::exists($pfEsiFiling->excel_file_path)) {
                // Generate CSV if it doesn't exist
                $this->pfEsiFilingService->generatePfEsiCsvFile($pfEsiFiling);
                $pfEsiFiling->refresh();
            }

            $fileUrl = \Illuminate\Support\Facades\Storage::url($pfEsiFiling->excel_file_path);

            return response()->json([
                'success' => true,
                'download_url' => $fileUrl,
                'filename' => basename($pfEsiFiling->excel_file_path)
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to generate PF/ESI CSV file', [], 0, $e);
        }
    }

    /**
     * Mark PF/ESI filing as filed
     */
    public function markAsFiled(Request $request, $id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'challan_number' => 'nullable|string|max:50',
            'challan_cin' => 'nullable|string|max:50',
            'challan_date' => 'nullable|date',
            'bank_reference_number' => 'nullable|string|max:100',
            'payment_mode' => 'nullable|in:online,challan,credit',
            'filing_reference' => 'nullable|string|max:100',
        ]);

        try {
            $pfEsiFiling = $this->pfEsiFilingService->findById($id);

            if (!$pfEsiFiling || $pfEsiFiling->company_id !== $company->id) {
                return response()->json(['message' => 'PF/ESI filing not found'], 404);
            }

            $updateData = $request->all();
            $updateData['filing_status'] = 'filed';
            $updateData['filed_at'] = now();

            $updatedItem = $this->pfEsiFilingService->update($id, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'PF/ESI filing marked as filed',
                'data' => new PfEsiFilingResource($updatedItem)
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark PF/ESI filing as filed', [], 0, $e);
        }
    }

    /**
     * Generate PF/ESI filing for a specific period
     */
    public function generateFiling(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'compliance_type' => 'required|in:pf,esi',
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $pfEsiFiling = $this->pfEsiFilingService->generatePfEsiFiling(
                $company->id,
                $request->compliance_type,
                $request->year_month,
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'PF/ESI filing generated successfully',
                'data' => new PfEsiFilingResource($pfEsiFiling)
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get PF/ESI filing statistics
     */
    public function getStats()
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $stats = $this->pfEsiFilingService->getPfEsiStats($company->id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve PF/ESI statistics', [], 0, $e);
        }
    }

    /**
     * Check minimum wage compliance
     */
    public function checkMinimumWageCompliance(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $compliance = $this->pfEsiFilingService->checkMinimumWageCompliance(
                $company->id,
                $request->year_month
            );

            return response()->json([
                'success' => true,
                'data' => $compliance
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to check minimum wage compliance', [], 0, $e);
        }
    }
}
