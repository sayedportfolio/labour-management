<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\GstFilingServiceInterface;
use App\Http\Resources\GstFilingResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class GstFilingController extends Controller
{
    protected $gstFilingService;

    public function __construct(GstFilingServiceInterface $gstFilingService)
    {
        $this->gstFilingService = $gstFilingService;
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
            if ($request->has('gst_return_type') && !empty($request->gst_return_type)) {
                $conditions['gst_return_type'] = $request->gst_return_type;
            }

            if ($request->has('filing_status') && !empty($request->filing_status)) {
                $conditions['filing_status'] = $request->filing_status;
            }

            $items = $this->gstFilingService->getPaginated($perPage, $conditions);

            return GstFilingResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve GST filings', [], 0, $e);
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
            'gst_return_type' => 'required|in:GSTR-1,GSTR-3B,GSTR-9',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after:period_start',
            'total_tax_amount' => 'nullable|numeric|min:0',
            'total_payable_amount' => 'nullable|numeric|min:0',
            'filing_status' => 'nullable|in:draft,ready_for_filing,filed,verified',
        ]);

        try {
            $data = $request->all();
            $data['company_id'] = $company->id;
            $data['gst_number'] = $company->gst_number;
            $data['generated_by'] = auth()->id();

            $item = $this->gstFilingService->create($data);

            return (new GstFilingResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create GST filing', [], 0, $e);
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
            $item = $this->gstFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            return new GstFilingResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve GST filing', [], 0, $e);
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
            $item = $this->gstFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            $data = $request->all();
            $updatedItem = $this->gstFilingService->update($id, $data);

            return new GstFilingResource($updatedItem);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update GST filing', [], 0, $e);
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
            $item = $this->gstFilingService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            $deleted = $this->gstFilingService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            return response()->json(['message' => 'GST filing deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete GST filing', [], 0, $e);
        }
    }

    /**
     * Download GST CSV file for portal upload
     */
    public function downloadCsv($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $gstFiling = $this->gstFilingService->findById($id);

            if (!$gstFiling || $gstFiling->company_id !== $company->id) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            if (!$gstFiling->excel_file_path || !\Illuminate\Support\Facades\Storage::exists($gstFiling->excel_file_path)) {
                // Generate CSV if it doesn't exist
                $this->gstFilingService->generateGstCsvFile($gstFiling);
                $gstFiling->refresh();
            }

            $fileUrl = \Illuminate\Support\Facades\Storage::url($gstFiling->excel_file_path);

            return response()->json([
                'success' => true,
                'download_url' => $fileUrl,
                'filename' => basename($gstFiling->excel_file_path)
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to generate GST CSV file', [], 0, $e);
        }
    }

    /**
     * Mark GST filing as filed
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
            $gstFiling = $this->gstFilingService->findById($id);

            if (!$gstFiling || $gstFiling->company_id !== $company->id) {
                return response()->json(['message' => 'GST filing not found'], 404);
            }

            $updateData = $request->all();
            $updateData['filing_status'] = 'filed';
            $updateData['filed_at'] = now();

            $updatedItem = $this->gstFilingService->update($id, $updateData);

            return response()->json([
                'success' => true,
                'message' => 'GST filing marked as filed',
                'data' => new GstFilingResource($updatedItem)
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark GST filing as filed', [], 0, $e);
        }
    }

    /**
     * Generate GST filing for a specific period
     */
    public function generateFiling(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'gst_return_type' => 'required|in:GSTR-1,GSTR-3B,GSTR-9',
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $gstFiling = $this->gstFilingService->generateGstFiling(
                $company->id,
                $request->gst_return_type,
                $request->year_month,
                auth()->id()
            );

            return response()->json([
                'success' => true,
                'message' => 'GST filing generated successfully',
                'data' => new GstFilingResource($gstFiling)
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get GST filing statistics
     */
    public function getStats()
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $stats = $this->gstFilingService->getGstStats($company->id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve GST statistics', [], 0, $e);
        }
    }
}
