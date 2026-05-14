<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Contracts\JobApplicationServiceInterface;
use App\Http\Resources\JobApplicationResource;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Exceptions\BusinessException;

class JobApplicationController extends Controller
{
    protected $jobApplicationService;

    public function __construct(JobApplicationServiceInterface $jobApplicationService)
    {
        $this->jobApplicationService = $jobApplicationService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $perPage = $request->get('per_page', 15);

            // Filter based on user role
            $conditions = [];
            $user = auth()->user();

            if ($user->hasRole('labour')) {
                // Filter by labour if user is a labour user
                $labour = $user->labour;
                if ($labour) {
                    $conditions['labour_id'] = $labour->id;
                }
            } elseif ($user->hasRole('company')) {
                // Filter by company if user is a company admin
                $company = $user->company;
                if ($company) {
                    $conditions['company_id'] = $company->id;
                }
            }

            $items = $this->jobApplicationService->getPaginated($perPage, $conditions);

            return JobApplicationResource::collection($items);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve job applications', [], 0, $e);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'job_post_id' => 'required|exists:job_posts,id',
            'cover_letter' => 'required|string|max:1000',
            'expected_salary' => 'nullable|numeric|min:0',
            'availability_date' => 'nullable|date|after:today',
        ]);

        try {
            $data = $request->all();

            // Find the labour record for the authenticated user
            $labour = auth()->user()->labour;
            if (!$labour) {
                return response()->json(['message' => 'Labour profile not found'], 404);
            }

            $data['labour_id'] = $labour->id; // Set the labour as the applicant
            $data['applied_at'] = now();
            $item = $this->jobApplicationService->create($data);

            return (new JobApplicationResource($item))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to create job application', [], 0, $e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $item = $this->jobApplicationService->findById($id);

            if (!$item) {
                return response()->json(['message' => 'JobApplication not found'], 404);
            }

            return new JobApplicationResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to retrieve job application', [], 0, $e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        try {
            $data = $request->all();
            $item = $this->jobApplicationService->update($id, $data);

            if (!$item) {
                return response()->json(['message' => 'JobApplication not found'], 404);
            }

            return new JobApplicationResource($item);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to update job application', [], 0, $e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $deleted = $this->jobApplicationService->delete($id);

            if (!$deleted) {
                return response()->json(['message' => 'JobApplication not found'], 404);
            }

            return response()->json(['message' => 'JobApplication deleted successfully'], 200);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to delete job application', [], 0, $e);
        }
    }

    /**
     * Shortlist a job application
     */
    public function shortlist(Request $request, $id)
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $application = $this->jobApplicationService->findById($id);

            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            $shortlistedApp = $this->jobApplicationService->shortlistApplication($id, $user->id);

            return response()->json([
                'message' => 'Application shortlisted successfully',
                'data' => new JobApplicationResource($shortlistedApp),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to shortlist application: ' . $e->getMessage(), [], 0, $e);
        }
    }

    /**
     * Schedule interview for an application
     */
    public function scheduleInterview(Request $request, $id)
    {
        $request->validate([
            'interview_date' => 'required|date|after:today',
            'interview_time' => 'nullable',
            'interview_location' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $user = auth()->user();

            $application = $this->jobApplicationService->findById($id);

            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            $interviewData = [
                'interview_date' => $request->interview_date,
                'interview_time' => $request->interview_time,
                'interview_location' => $request->interview_location,
                'notes' => $request->notes,
                'scheduled_by' => $user->id,
            ];

            $scheduledApp = $this->jobApplicationService->scheduleInterview($id, $interviewData);

            return response()->json([
                'message' => 'Interview scheduled successfully',
                'data' => new JobApplicationResource($scheduledApp),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to schedule interview: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Approve a job application
     */
    public function approve(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $user = auth()->user();

            $application = $this->jobApplicationService->findById($id);

            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            $approvedApp = $this->jobApplicationService->approveApplication($id, $user->id, [
                'notes' => $request->notes,
            ]);

            return response()->json([
                'message' => 'Application approved successfully',
                'data' => new JobApplicationResource($approvedApp),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to approve application: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Reject a job application
     */
    public function reject(Request $request, $id)
    {
        $request->validate([
            'reason' => 'required|string|max:1000',
        ]);

        try {
            $user = auth()->user();

            $application = $this->jobApplicationService->findById($id);

            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            $rejectedApp = $this->jobApplicationService->rejectApplication($id, $user->id, $request->reason);

            return response()->json([
                'message' => 'Application rejected successfully',
                'data' => new JobApplicationResource($rejectedApp),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to reject application: ' . $e->getMessage(), [], 'OPERATION_FAILED', 500, $e);
        }
    }

    /**
     * Extend job offer
     */
    public function extendOffer(Request $request, $id)
    {
        $request->validate([
            'salary' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date|after:today',
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            $user = auth()->user();

            $application = $this->jobApplicationService->findById($id);

            if (!$application) {
                return response()->json(['message' => 'Application not found'], 404);
            }

            $offerData = [
                'salary' => $request->salary,
                'start_date' => $request->start_date,
                'notes' => $request->notes,
                'extended_by' => $user->id,
            ];

            $offeredApp = $this->jobApplicationService->extendOffer($id, $offerData);

            return response()->json([
                'message' => 'Job offer extended successfully',
                'data' => new JobApplicationResource($offeredApp),
            ]);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to extend offer: ' . $e->getMessage(), [], 0, $e);
        }
    }

    /**
     * Get application statistics
     */
    public function getStatistics(Request $request)
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $jobPostId = $request->get('job_post_id');
            $statistics = $this->jobApplicationService->getApplicationStatistics($company->id, $jobPostId);

            return response()->json($statistics);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get statistics: ' . $e->getMessage(), [], 0, $e);
        }
    }

    /**
     * Get pending applications
     */
    public function getPending()
    {
        try {
            $user = auth()->user();
            $company = $user->company;

            if (!$company) {
                return response()->json(['message' => 'Company not found'], 404);
            }

            $pendingApplications = $this->jobApplicationService->getPendingApplications($company->id);

            return JobApplicationResource::collection($pendingApplications);
        } catch (\Exception $e) {
            throw new BusinessException('Failed to get pending applications: ' . $e->getMessage(), [], 0, $e);
        }
    }
}
