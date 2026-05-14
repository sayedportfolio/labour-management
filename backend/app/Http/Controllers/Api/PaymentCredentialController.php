<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\PaymentCredentialServiceInterface;
use App\Http\Resources\PaymentCredentialResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class PaymentCredentialController extends Controller
{
    protected $paymentCredentialService;

    public function __construct(PaymentCredentialServiceInterface $paymentCredentialService)
    {
        $this->paymentCredentialService = $paymentCredentialService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);

            // For company users, only show their own credentials
            // For super admins, show all (handled in service)
            $conditions = [];
            if (auth()->user()->hasRole('company')) {
                $company = auth()->user()->company;
                if ($company) {
                    $conditions['company_id'] = $company->id;
                }
            }

            $items = $this->paymentCredentialService->getPaginated($perPage, $conditions);

            return PaymentCredentialResource::collection($items);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while retrieving payment credentials', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve payment credentials', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'gateway_name' => 'required|string|max:100',
            'gateway_type' => 'required|string|max:50',
            'credentials' => 'nullable|array',
            'config' => 'nullable|array',
            'is_active' => 'boolean',
            'is_test_mode' => 'boolean',
        ]);

        try {
            $data = $request->all();

            // For company users, automatically set the company_id
            if (auth()->user()->hasRole('company')) {
                $company = auth()->user()->company;
                if ($company) {
                    $data['company_id'] = $company->id;
                }
            }

            $item = $this->paymentCredentialService->create($data);

            return (new PaymentCredentialResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Illuminate\Database\QueryException $e) {
            throw new BusinessException('Database error occurred while creating payment credential', [], 'DATA_INTEGRITY_ERROR', null, $e);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create payment credential', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->paymentCredentialService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'PaymentCredential not found'], 404);
            }

            return new PaymentCredentialResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve payment credential', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->paymentCredentialService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'PaymentCredential not found'], 404);
            }

            return new PaymentCredentialResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update payment credential', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->paymentCredentialService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'PaymentCredential not found'], 404);
            }

            return response()->json(['message' => 'PaymentCredential deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete payment credential', [], 'OPERATION_FAILED', null, $e);
        }
    }
}
