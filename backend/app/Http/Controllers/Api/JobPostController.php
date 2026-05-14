<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\JobPostServiceInterface;
use App\Http\Resources\JobPostResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class JobPostController extends Controller
{
    protected $jobPostService;

    public function __construct(JobPostServiceInterface $jobPostService)
    {
        $this->jobPostService = $jobPostService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);

            // Filter by company if user is a company admin
            $conditions = [];
            if (auth()->user()->hasRole('company')) {
                $company = auth()->user()->company;
                if ($company) {
                    $conditions['company_id'] = $company->id;
                }
            }

            $items = $this->jobPostService->getPaginated($perPage, $conditions);

            return JobPostResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve job posts', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string|max:1000',
            'requirements' => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
            'salary_min' => 'nullable|numeric|min:0',
            'salary_max' => 'nullable|numeric|min:0|gte:salary_min',
            'job_type' => 'required|in:full_time,part_time,contract,temporary',
            'skill_category' => 'nullable|string|max:100',
            'experience_level' => 'nullable|string|max:100',
            'experience_required' => 'nullable|integer|min:0',
            'application_deadline' => 'nullable|date|after:today',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'is_active' => 'boolean',
        ]);

        try {
            $data = $request->all();
            $data['company_id'] = auth()->user()->company->id; // Set the company from authenticated user

            // Map frontend field names to backend field names
            if (isset($data['location'])) {
                $data['work_location'] = $data['location'];
                unset($data['location']);
            }

            if (isset($data['salary_range_min'])) {
                $data['salary_min'] = $data['salary_range_min'];
                unset($data['salary_range_min']);
            }

            if (isset($data['salary_range_max'])) {
                $data['salary_max'] = $data['salary_range_max'];
                unset($data['salary_range_max']);
            }

            // Set default status to published if active
            if (!isset($data['status'])) {
                $data['status'] = $data['is_active'] ? 'published' : 'draft';
            }

            $item = $this->jobPostService->create($data);

            return (new JobPostResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create job post', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->jobPostService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'JobPost not found'], 404);
            }

            return new JobPostResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve job post', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->jobPostService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'JobPost not found'], 404);
            }

            return new JobPostResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update job post', [], 'OPERATION_FAILED', null, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->jobPostService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'JobPost not found'], 404);
            }

            return response()->json(['message' => 'JobPost deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete job post', [], 'OPERATION_FAILED', null, $e);
        }
    }
}
