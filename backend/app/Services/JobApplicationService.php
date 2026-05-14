<?php

namespace App\Services;

use App\Services\Contracts\JobApplicationServiceInterface;
use App\Repositories\Contracts\JobApplicationRepositoryInterface;
use App\Models\JobApplication;
use App\Models\JobPost;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class JobApplicationService implements JobApplicationServiceInterface
{
    protected $JobApplicationRepository;

    public function __construct(JobApplicationRepositoryInterface $JobApplicationRepository)
    {
        $this->JobApplicationRepository = $JobApplicationRepository;
    }

    public function getAll(): Collection
    {
        return $this->JobApplicationRepository->all();
    }

    public function getPaginated(int $perPage = 15, array $conditions = []): LengthAwarePaginator
    {
        // Build query directly from model
        $query = \App\Models\JobApplication::query();

        // Apply conditions
        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                $query = $query->whereIn($field, $value);
            } else {
                $query = $query->where($field, $value);
            }
        }

        return $query->paginate($perPage);
    }

    public function findById($id)
    {
        return $this->JobApplicationRepository->find($id);
    }

    public function create(array $data)
    {
        // Add business logic here if needed
        return $this->JobApplicationRepository->create($data);
    }

    public function update($id, array $data)
    {
        // Add business logic here if needed
        return $this->JobApplicationRepository->update($id, $data);
    }

    public function delete($id): bool
    {
        // Add business logic here if needed
        return $this->JobApplicationRepository->delete($id);
    }

    public function findWhere(array $conditions)
    {
        // Add business logic here if needed
        $query = $this->JobApplicationRepository->all()->toQuery();

        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                $query = $query->whereIn($field, $value);
            } else {
                $query = $query->where($field, $value);
            }
        }

        return $query->get();
    }

    /**
     * Approve a job application (select for hiring)
     */
    public function approveApplication(int $applicationId, int $approverId, array $notes = []): JobApplication
    {
        $application = JobApplication::findOrFail($applicationId);

        if (!in_array($application->status, ['shortlisted', 'interview_scheduled'])) {
            throw new \Exception('Application must be shortlisted or have interview scheduled before approval');
        }

        $application->update([
            'status' => 'approved',
            'notes' => $notes['notes'] ?? null,
            'approved_by' => $approverId,
            'approved_at' => now(),
        ]);

        Log::info('Job application approved', [
            'application_id' => $applicationId,
            'approver_id' => $approverId,
            'job_post_id' => $application->job_post_id,
        ]);

        return $application->fresh();
    }

    /**
     * Reject a job application
     */
    public function rejectApplication(int $applicationId, int $approverId, string $reason): JobApplication
    {
        $application = JobApplication::findOrFail($applicationId);

        $application->update([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'rejected_by' => $approverId,
            'rejected_at' => now(),
        ]);

        Log::info('Job application rejected', [
            'application_id' => $applicationId,
            'approver_id' => $approverId,
            'reason' => $reason,
        ]);

        return $application->fresh();
    }

    /**
     * Shortlist a job application
     */
    public function shortlistApplication(int $applicationId, int $approverId): JobApplication
    {
        $application = JobApplication::findOrFail($applicationId);

        if ($application->status !== 'pending') {
            throw new \Exception('Only pending applications can be shortlisted');
        }

        $application->update([
            'status' => 'shortlisted',
            'notes' => 'Application shortlisted for further review',
            'reviewed_by' => $approverId,
            'reviewed_at' => now(),
        ]);

        Log::info('Job application shortlisted', [
            'application_id' => $applicationId,
            'approver_id' => $approverId,
        ]);

        return $application->fresh();
    }

    /**
     * Schedule interview for an application
     */
    public function scheduleInterview(int $applicationId, array $interviewData): JobApplication
    {
        $application = JobApplication::findOrFail($applicationId);

        if (!in_array($application->status, ['pending', 'shortlisted'])) {
            throw new \Exception('Application must be pending or shortlisted to schedule interview');
        }

        $application->update([
            'status' => 'interview_scheduled',
            'interview_date' => $interviewData['interview_date'],
            'interview_time' => $interviewData['interview_time'] ?? null,
            'interview_location' => $interviewData['interview_location'] ?? null,
            'interview_notes' => $interviewData['notes'] ?? null,
            'interviewcheduled_by' => $interviewData['scheduled_by'] ?? auth()->id(),
            'interview_scheduled_at' => now(),
        ]);

        Log::info('Interview scheduled', [
            'application_id' => $applicationId,
            'interview_date' => $interviewData['interview_date'],
        ]);

        return $application->fresh();
    }

    /**
     * Extend job offer to applicant
     */
    public function extendOffer(int $applicationId, array $offerData): JobApplication
    {
        $application = JobApplication::findOrFail($applicationId);

        if ($application->status !== 'approved') {
            throw new \Exception('Application must be approved before extending offer');
        }

        $application->update([
            'status' => 'offer_extended',
            'offer_salary' => $offerData['salary'] ?? null,
            'offer_start_date' => $offerData['start_date'] ?? null,
            'offer_notes' => $offerData['notes'] ?? null,
            'offer_extended_by' => $offerData['extended_by'] ?? auth()->id(),
            'offer_extended_at' => now(),
        ]);

        Log::info('Job offer extended', [
            'application_id' => $applicationId,
            'start_date' => $offerData['start_date'] ?? null,
        ]);

        return $application->fresh();
    }

    /**
     * Get application statistics
     */
    public function getApplicationStatistics(int $companyId, int $jobPostId = null): array
    {
        $query = JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        });

        if ($jobPostId) {
            $query->where('job_post_id', $jobPostId);
        }

        $applications = $query->get();

        return [
            'total_applications' => $applications->count(),
            'pending' => $applications->where('status', 'pending')->count(),
            'shortlisted' => $applications->where('status', 'shortlisted')->count(),
            'interview_scheduled' => $applications->where('status', 'interview_scheduled')->count(),
            'approved' => $applications->where('status', 'approved')->count(),
            'offer_extended' => $applications->where('status', 'offer_extended')->count(),
            'rejected' => $applications->where('status', 'rejected')->count(),
            'withdrawn' => $applications->where('status', 'withdrawn')->count(),
        ];
    }

    /**
     * Get pending applications for a company
     */
    public function getPendingApplications(int $companyId): Collection
    {
        return JobApplication::whereHas('jobPost', function ($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })
            ->where('status', 'pending')
            ->with(['jobPost', 'labour'])
            ->orderBy('created_at', 'desc')
            ->get();
    }
}
