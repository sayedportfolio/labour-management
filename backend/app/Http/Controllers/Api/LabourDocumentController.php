<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\LabourDocumentServiceInterface;
use App\Http\Resources\LabourDocumentResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class LabourDocumentController extends Controller
{
    protected $labourDocumentService;

    public function __construct(LabourDocumentServiceInterface $labourDocumentService)
    {
        $this->labourDocumentService = $labourDocumentService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = auth()->user();

        try {
            $perPage = $request->get('per_page', 15);

            if ($user->hasRole('company')) {
                // Company users see all labour documents for their company
                $company = $user->company;
                if (!$company) {
                    return response()->json(['message' => 'Company not found'], 404);
                }
                $items = $this->labourDocumentService->getPaginated($perPage, ['company_id' => $company->id]);
                return LabourDocumentResource::collection($items);
            } elseif ($user->hasRole('labour')) {
                // Labour users see only their own documents
                $labour = \App\Models\Labour::where('user_id', $user->id)->first();
                if (!$labour) {
                    return response()->json(['data' => []]);
                }
                $items = $this->labourDocumentService->getPaginated($perPage, ['labour_id' => $labour->id]);
                return LabourDocumentResource::collection($items);
            } elseif ($user->hasRole('super_admin')) {
                // Super admin can see all documents
                $items = $this->labourDocumentService->getPaginated($perPage);
                return LabourDocumentResource::collection($items);
            }

            return response()->json(['message' => 'Unauthorized'], 403);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Failed to retrieve labour documents: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,gif,xls,xlsx', // 10MB max
            'document_type' => 'required|string|max:255',
            'document_number' => 'nullable|string|max:255',
            'issue_date' => 'nullable|date',
            'expiry_date' => 'nullable|date|after:issue_date',
            'status' => 'nullable|string|in:pending,approved,rejected,expired',
        ]);

        try {
            $user = auth()->user();
            $labourId = $request->input('labour_id');

            // For company users, verify they have access to the labour
            if ($user->hasRole('company')) {
                $labour = \App\Models\Labour::where('id', $labourId)
                    ->where('current_employer_id', $user->company->id)
                    ->first();

                if (!$labour) {
                    return response()->json(['message' => 'Labour not found or access denied'], 403);
                }
            } elseif ($user->hasRole('labour')) {
                // Labour users can only upload their own documents
                $labour = \App\Models\Labour::where('user_id', $user->id)->first();
                if (!$labour || $labour->id != $labourId) {
                    return response()->json(['message' => 'Access denied'], 403);
                }
            } else {
                return response()->json(['message' => 'Access denied'], 403);
            }

            // Handle file upload
            if ($request->hasFile('file')) {
                $file = $request->file('file');

                // Generate unique filename
                $originalName = $file->getClientOriginalName();
                $extension = $file->getClientOriginalExtension();
                $filename = time() . '_' . uniqid() . '_' . preg_replace('/[^A-Za-z0-9\-_.]/', '', $originalName);

                // Store file in storage/app/labour-documents directory
                $path = $file->storeAs('labour-documents', $filename, 'local');

                if (!$path) {
                    throw new \Exception('Failed to store file');
                }

                // Create document record
                $documentData = [
                    'labour_id' => $labour->id,
                    'company_id' => $labour->current_employer_id,
                    'document_type' => $request->input('document_type'),
                    'document_number' => $request->input('document_number'),
                    'file_path' => $path,
                    'file_name' => $originalName,
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                    'issue_date' => $request->input('issue_date'),
                    'expiry_date' => $request->input('expiry_date'),
                    'status' => $request->input('status', 'pending'),
                    'uploaded_by' => $user->id,
                    'notes' => $request->input('notes')
                ];

                $item = \App\Models\LabourDocument::create($documentData);

                return (new LabourDocumentResource($item))
                    ->response()
                    ->setStatusCode(Response::HTTP_CREATED);
            } else {
                return response()->json(['message' => 'No file uploaded'], 400);
            }
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create labour document', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->labourDocumentService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'LabourDocument not found'], 404);
            }

            return new LabourDocumentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve labour document', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->labourDocumentService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'LabourDocument not found'], 404);
            }

            return new LabourDocumentResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update labour document', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->labourDocumentService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'LabourDocument not found'], 404);
            }

            return response()->json(['message' => 'LabourDocument deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete labour document', [], 0, $e);
        }
    }

    /**
     * Download the specified document file.
     */
    public function download($id)
    {
        try {
            $document = $this->labourDocumentService->findById($id);

            if (!$document) {
                return response()->json(['message' => 'Document not found'], 404);
            }

            // Check if user has access to this document
            $user = auth()->user();
            $hasAccess = false;

            if ($user->hasRole('super_admin')) {
                $hasAccess = true;
            } elseif ($user->hasRole('company')) {
                $hasAccess = $document->company_id === $user->company->id;
            } elseif ($user->hasRole('labour')) {
                $labour = \App\Models\Labour::where('user_id', $user->id)->first();
                $hasAccess = $labour && $document->labour_id === $labour->id;
            }

            if (!$hasAccess) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            if (!$document->file_path || !file_exists(storage_path('app/private/' . $document->file_path))) {
                return response()->json(['message' => 'File not found'], 404);
            }

            return response()->download(storage_path('app/private/' . $document->file_path), $document->file_name);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to download document', [], 0, $e);
        }
    }

    /**
     * View the specified document file in browser.
     */
    public function view($id)
    {
        try {
            $document = $this->labourDocumentService->findById($id);

            if (!$document) {
                return response()->json(['message' => 'Document not found'], 404);
            }

            // Check if user has access to this document
            $user = auth()->user();
            $hasAccess = false;

            if ($user->hasRole('super_admin')) {
                $hasAccess = true;
            } elseif ($user->hasRole('company')) {
                $hasAccess = $document->company_id === $user->company->id;
            } elseif ($user->hasRole('labour')) {
                $labour = \App\Models\Labour::where('user_id', $user->id)->first();
                $hasAccess = $labour && $document->labour_id === $labour->id;
            }

            if (!$hasAccess) {
                return response()->json(['message' => 'Access denied'], 403);
            }

            if (!$document->file_path || !file_exists(storage_path('app/private/' . $document->file_path))) {
                return response()->json(['message' => 'File not found'], 404);
            }

            $filePath = storage_path('app/private/' . $document->file_path);
            $mimeType = $document->mime_type ?: mime_content_type($filePath);

            return response()->file($filePath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . $document->file_name . '"'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to view document', [], 0, $e);
        }
    }
}
