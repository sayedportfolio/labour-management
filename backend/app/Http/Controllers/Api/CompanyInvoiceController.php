<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\CompanyInvoiceServiceInterface;
use App\Http\Resources\CompanyInvoiceResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class CompanyInvoiceController extends Controller
{
    protected $companyInvoiceService;

    public function __construct(CompanyInvoiceServiceInterface $companyInvoiceService)
    {
        $this->companyInvoiceService = $companyInvoiceService;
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
            if ($request->has('status') && !empty($request->status)) {
                $conditions['status'] = $request->status;
            }

            if ($request->has('invoice_type') && !empty($request->invoice_type)) {
                $conditions['invoice_type'] = $request->invoice_type;
            }

            if ($request->has('billing_period') && !empty($request->billing_period)) {
                $conditions['billing_period'] = $request->billing_period;
            }

            $items = $this->companyInvoiceService->getPaginated($perPage, $conditions);

            return CompanyInvoiceResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve company invoices', [], 0, $e);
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
            'invoice_type' => 'required|in:salary,custom',
            'client_name' => 'nullable|string|max:255',
            'client_address' => 'nullable|string',
            'client_email' => 'nullable|email',
            'client_phone' => 'nullable|string|max:20',
            'client_gst' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:1000',
            'items' => 'nullable|array',
            'items.*.description' => 'required_with:items|string|max:255',
            'items.*.quantity' => 'required_with:items|numeric|min:1',
            'items.*.rate' => 'required_with:items|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'due_date' => 'nullable|date|after:today',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $data = $request->all();
            $data['company_id'] = $company->id;
            $data['created_by'] = auth()->id();

            $item = $this->companyInvoiceService->create($data);

            return (new CompanyInvoiceResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create company invoice', [], 0, $e);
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
            $item = $this->companyInvoiceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            return new CompanyInvoiceResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve company invoice', [], 0, $e);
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
            $item = $this->companyInvoiceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            // Prevent updating paid or sent invoices
            if (in_array($item->status, ['paid', 'sent'])) {
                return response()->json(['message' => 'Cannot update paid or sent invoices'], 422);
            }

            $request->validate([
                'client_name' => 'nullable|string|max:255',
                'client_address' => 'nullable|string',
                'client_email' => 'nullable|email',
                'client_phone' => 'nullable|string|max:20',
                'client_gst' => 'nullable|string|max:20',
                'description' => 'nullable|string|max:1000',
                'items' => 'nullable|array',
                'items.*.description' => 'required_with:items|string|max:255',
                'items.*.quantity' => 'required_with:items|numeric|min:1',
                'items.*.rate' => 'required_with:items|numeric|min:0',
                'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
                'due_date' => 'nullable|date',
                'notes' => 'nullable|string|max:1000',
            ]);

            $data = $request->all();
            $updatedItem = $this->companyInvoiceService->update($id, $data);

            return new CompanyInvoiceResource($updatedItem);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update company invoice', [], 0, $e);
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
            $item = $this->companyInvoiceService->findById($id);

            if (!$item || $item->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            // Prevent deleting paid or sent invoices
            if (in_array($item->status, ['paid', 'sent'])) {
                return response()->json(['message' => 'Cannot delete paid or sent invoices'], 422);
            }

            $deleted = $this->companyInvoiceService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            return response()->json(['message' => 'Invoice deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete company invoice', [], 0, $e);
        }
    }

    /**
     * Download invoice PDF
     */
    public function downloadPdf($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $invoice = $this->companyInvoiceService->findById($id);

            if (!$invoice || $invoice->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            $pdfUrl = $this->companyInvoiceService->getInvoicePdfUrl($invoice);

            return response()->json([
                'success' => true,
                'download_url' => $pdfUrl,
                'filename' => 'invoice_' . $invoice->invoice_number . '.pdf'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to generate invoice PDF', [], 0, $e);
        }
    }

    /**
     * Mark invoice as sent
     */
    public function markAsSent($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $invoice = $this->companyInvoiceService->findById($id);

            if (!$invoice || $invoice->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            $success = $this->companyInvoiceService->markAsSent($id);

            if (!$success) {
                return response()->json(['message' => 'Failed to update invoice status'], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice marked as sent',
                'data' => new CompanyInvoiceResource($invoice->fresh())
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark invoice as sent', [], 0, $e);
        }
    }

    /**
     * Mark invoice as paid
     */
    public function markAsPaid($id)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $invoice = $this->companyInvoiceService->findById($id);

            if (!$invoice || $invoice->company_id !== $company->id) {
                return response()->json(['message' => 'Invoice not found'], 404);
            }

            $success = $this->companyInvoiceService->markAsPaid($id);

            if (!$success) {
                return response()->json(['message' => 'Failed to update invoice status'], 500);
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice marked as paid',
                'data' => new CompanyInvoiceResource($invoice->fresh())
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to mark invoice as paid', [], 0, $e);
        }
    }

    /**
     * Get invoice statistics
     */
    public function getStats()
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        try {
            $stats = $this->companyInvoiceService->getInvoiceStats($company->id);

            return response()->json([
                'success' => true,
                'data' => $stats
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve invoice statistics', [], 0, $e);
        }
    }

    /**
     * Create salary invoice for a specific month
     */
    public function createSalaryInvoice(Request $request)
    {
        $company = auth()->user()->company;

        if (!$company) {
            return response()->json(['message' => 'Company not found'], 404);
        }

        $request->validate([
            'year_month' => 'required|date_format:Y-m',
        ]);

        try {
            $invoice = $this->companyInvoiceService->createSalaryInvoice(
                $company->id,
                $request->year_month,
                auth()->id()
            );

            if (!$invoice) {
                return response()->json([
                    'message' => 'No paid salaries found for the specified month'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Salary invoice created successfully',
                'data' => new CompanyInvoiceResource($invoice)
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create salary invoice', [], 0, $e);
        }
    }
}
