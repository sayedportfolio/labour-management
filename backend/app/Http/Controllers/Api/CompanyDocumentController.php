<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\CompanyDocumentServiceInterface;
use App\Http\Resources\CompanyDocumentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Exceptions\BusinessException;

class CompanyDocumentController extends Controller
{
    protected $companyDocumentService;

    public function __construct(CompanyDocumentServiceInterface $companyDocumentService)
    {
        $this->companyDocumentService = $companyDocumentService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $user = auth()->user();

            // Company users OR super admin can access company documents
            if (!$user->hasRole('company') && !$user->hasRole('super_admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company or Super Admin role required.'
                ], 403);
            }

            // Check if user has a company
            if (!$user->company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $companyId = $user->company->id;
            $perPage = $request->get('per_page', 15);
            $items = $this->companyDocumentService->getPaginated($perPage, ['company_id' => $companyId]);

            return CompanyDocumentResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve companydocuments', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'document_type' => 'required|string|max:255',
            'document_number' => 'required|string|max:255',
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240', // 10MB max
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'status' => 'required|string|in:active,expired,rejected',
        ]);

        try {
            $user = auth()->user();

            // Only company users can upload company documents
            if (!$user->hasRole('company')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company role required.'
                ], 403);
            }

            // Set company_id from the authenticated user
            $companyId = null;
            if ($user->hasRole('company')) {
                $company = $user->company;
                if ($company) {
                    $companyId = $company->id;
                }
            }

            // Handle file upload
            $file = $request->file('file');
            $fileName = time() . '_' . $file->getClientOriginalName();
            $filePath = $file->storeAs('company_documents', $fileName, 'public');

            // Prepare data for database
            $data = [
                'company_id' => $companyId,
                'document_type' => $request->document_type,
                'document_number' => $request->document_number,
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_size' => $file->getSize(),
                'mime_type' => $file->getMimeType(),
                'issue_date' => $request->issue_date,
                'expiry_date' => $request->expiry_date,
                'status' => $request->status,
                'uploaded_by' => $user->id,
            ];

            // Create the company document
            $item = \App\Models\CompanyDocument::create($data);

            return (new CompanyDocumentResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create company document: ' . $e->getMessage(), [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $user = auth()->user();

            // Only company users can view company documents
            if (!$user->hasRole('company')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company role required.'
                ], 403);
            }

            $item = $this->companyDocumentService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'CompanyDocument not found'], 404);
            }

            return new CompanyDocumentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve companydocument', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $user = auth()->user();

            // Only company users can update company documents
            if (!$user->hasRole('company')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company role required.'
                ], 403);
            }

            $data = $request->all();
            $item = $this->companyDocumentService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'CompanyDocument not found'], 404);
            }

            return new CompanyDocumentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update companydocument', [], 0, $e);
        }
    }

    /**
     * Download the uploaded file
     */
    public function download($id)
    {
        try {
            $user = auth()->user();

            // Company users OR super admin can download company documents
            if (!$user->hasRole('company') && !$user->hasRole('super_admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company or Super Admin role required.'
                ], 403);
            }

            $document = $this->companyDocumentService->findById($id);

            if (!$document) {
                return response()->json(['message' => 'Document not found'], 404);
            }

            // For company users, check if they have access to this document
            // Super admin can access any document without needing a company
            if ($user->hasRole('company')) {
                if (!$user->company || $user->company->id !== $document->company_id) {
                    return response()->json(['message' => 'Access denied'], 403);
                }
            }
            // Super admin bypasses company check - they can download any document

            // Use the public disk path
            $filePath = public_path('storage/' . $document->file_path);

            // Debug: log the path
            Log::info('Download attempt - Document ID: ' . $id);
            Log::info('File path: ' . $filePath);
            Log::info('File exists: ' . (file_exists($filePath) ? 'yes' : 'no'));

            if (!file_exists($filePath)) {
                // Try alternative path
                $altPath = storage_path('app/public/' . $document->file_path);
                Log::info('Alt file path: ' . $altPath);
                Log::info('Alt file exists: ' . (file_exists($altPath) ? 'yes' : 'no'));

                if (file_exists($altPath)) {
                    $filePath = $altPath;
                } else {
                    return response()->json(['message' => 'File not found on server: ' . $filePath], 404);
                }
            }

            return response()->download($filePath, $document->file_name);
        } catch (\Exception $e) {
            Log::error('Download error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Failed to download document: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $user = auth()->user();

            // Only company users can delete company documents
            if (!$user->hasRole('company')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Access denied. Company role required.'
                ], 403);
            }

            $document = $this->companyDocumentService->findById($id);

            if (!$document) {
                return response()->json(['message' => 'CompanyDocument not found'], 404);
            }

            // Delete the file from storage
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }

            $deleted = $this->companyDocumentService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'CompanyDocument not found'], 404);
            }

            return response()->json(['message' => 'CompanyDocument deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete companydocument', [], 0, $e);
        }
    }
}
