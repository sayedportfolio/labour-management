<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\Contracts\CompanyServiceInterface;
use App\Http\Resources\CompanyResource;
use App\Http\Requests\CreateCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Exceptions\BusinessException;

class CompanyController extends Controller
{
    protected $companyService;

    public function __construct(CompanyServiceInterface $companyService)
    {
        $this->companyService = $companyService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);
            $search = $request->get('search');
            $status = $request->get('status');

            $query = Company::query()->orderByDesc('id');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('gst_number', 'like', "%{$search}%");
                });
            }

            if ($status === 'active') {
                $query->where('is_active', true);
            } elseif ($status === 'inactive') {
                $query->where('is_active', false);
            }

            $items = $query->paginate($perPage);

            return CompanyResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve companies', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CreateCompanyRequest $request)
    {
        try {
            $data = $request->validated();
            $item = $this->companyService->create($data);

            return response()->json([
                'success' => true,
                'data' => new CompanyResource($item)
            ], Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create company', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id = null)
    {
        try {
            // If no ID provided, get current user's company
            if (!$id) {
                $user = Auth::user();
                if (!$user || !$user->company) {
                    return response()->json(['message' => 'Company not found'], 404);
                }
                $id = $user->company->id;
            }

            $item = $this->companyService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => new CompanyResource($item)
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve company', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCompanyRequest $request, $id = null)
    {
        try {
            $data = $request->validated();

            // If no ID provided, update current user's company
            if (!$id) {
                $user = Auth::user();
                if (!$user || !$user->company) {
                    return response()->json(['message' => 'Company not found'], 404);
                }
                $id = $user->company->id;
            }

            $item = $this->companyService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            return response()->json([
                'success' => true,
                'data' => $item
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update company', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->companyService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            return response()->json(['message' => 'Company deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete company', [], 0, $e);
        }
    }

    /**
     * Get detailed company information for super admin.
     */
    public function getDetailed($id)
    {
        try {
            // Get company without using resource to avoid issues
            $item = \App\Models\Company::find($id);

            if (!$item) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            // Get related data manually - Labour uses current_employer_id to reference company
            $labours = \App\Models\Labour::where('current_employer_id', $id)->get();
            $documents = \App\Models\CompanyDocument::where('company_id', $id)->get();
            $subscription = \App\Models\CompanySubscription::where('company_id', $id)->latest()->first();

            $subscriptionData = null;
            if ($subscription) {
                $plan = \App\Models\SubscriptionPlan::find($subscription->subscription_plan_id);
                $subscriptionData = [
                    'id' => $subscription->id,
                    'plan_name' => $plan ? $plan->name : null,
                    'price' => $subscription->price ?? ($plan ? $plan->price : null),
                    'billing_cycle' => $subscription->billing_cycle ?? ($plan ? $plan->billing_cycle : null),
                    'starts_at' => $subscription->current_period_start,
                    'ends_at' => $subscription->current_period_end,
                    'status' => $subscription->status,
                ];
            }

            // Return company data as array directly without using resource
            $companyData = [
                'id' => $item->id,
                'name' => $item->name,
                'email' => $item->email,
                'phone' => $item->phone,
                'industry' => $item->industry,
                'gst_number' => $item->gst_number,
                'pan_number' => $item->pan_number,
                'address' => $item->address,
                'city' => $item->city,
                'state' => $item->state,
                'pincode' => $item->pincode,
                'contact_person' => $item->contact_person,
                'contact_person_phone' => $item->contact_person_phone,
                'is_active' => $item->is_active,
                'subscription_expires_at' => $item->subscription_expires_at,
                'created_at' => $item->created_at,
                'updated_at' => $item->updated_at,
                'status' => $item->is_active ? 'active' : 'inactive',
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'company' => $companyData,
                    'labours' => $labours->map(fn($labour) => [
                        'id' => $labour->id,
                        'name' => $labour->first_name . ' ' . ($labour->last_name ?? ''),
                        'phone' => $labour->phone,
                        'aadhaar_number' => $labour->aadhaar_number,
                        'is_active' => $labour->is_active,
                        'created_at' => $labour->created_at,
                    ]),
                    'subscription' => $subscriptionData,
                    'documents' => $documents->map(fn($doc) => [
                        'id' => $doc->id,
                        'title' => $doc->title,
                        'document_type' => $doc->document_type,
                        'file_name' => $doc->file_name,
                        'file_path' => $doc->file_path,
                        'download_url' => url('api/v1/admin/download-company-document/' . $doc->id),
                        'download_endpoint' => '/v1/admin/download-company-document/' . $doc->id,
                        'created_at' => $doc->created_at,
                    ]),
                    'statistics' => [
                        'total_labours' => $labours->count(),
                        'active_labours' => $labours->where('is_active', true)->count(),
                        'total_documents' => $documents->count(),
                    ],
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('getDetailed error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error loading company details',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Suspend a company and its linked user account.
     */
    public function suspend($id)
    {
        try {
            $company = \App\Models\Company::find($id);

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            DB::transaction(function () use ($company) {
                $company->is_active = false;
                $company->save();

                if (!empty($company->user_id)) {
                    $user = \App\Models\User::find($company->user_id);
                    if ($user) {
                        $user->is_active = false;
                        $user->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Company account suspended successfully.'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to suspend company', [], 0, $e);
        }
    }

    /**
     * Activate a company and its linked user account.
     */
    public function activate($id)
    {
        try {
            $company = \App\Models\Company::find($id);

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            DB::transaction(function () use ($company) {
                $company->is_active = true;
                $company->save();

                if (!empty($company->user_id)) {
                    $user = \App\Models\User::find($company->user_id);
                    if ($user) {
                        $user->is_active = true;
                        $user->save();
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Company account activated successfully.'
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to activate company', [], 0, $e);
        }
    }
}
