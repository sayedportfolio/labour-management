<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

// Repository Interfaces
use App\Repositories\Contracts\JobPostRepositoryInterface;
use App\Repositories\Contracts\JobApplicationRepositoryInterface;
use App\Repositories\Contracts\AttendanceRepositoryInterface;
use App\Repositories\Contracts\AuditLogRepositoryInterface;
use App\Repositories\Contracts\CompanyDocumentRepositoryInterface;
use App\Repositories\Contracts\CompanyInvoiceRepositoryInterface;
use App\Repositories\Contracts\CompanyRepositoryInterface;
use App\Repositories\Contracts\CompanySubscriptionRepositoryInterface;
use App\Repositories\Contracts\GstFilingRepositoryInterface;
use App\Repositories\Contracts\LabourAdvanceRepositoryInterface;
use App\Repositories\Contracts\LabourDocumentRepositoryInterface;
use App\Repositories\Contracts\LabourOvertimeRepositoryInterface;
use App\Repositories\Contracts\LabourRepositoryInterface;
use App\Repositories\Contracts\LeaveRequestRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\PaymentCredentialRepositoryInterface;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Repositories\Contracts\PfEsiFilingRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Repositories\Contracts\SalaryRecordRepositoryInterface;
use App\Repositories\Contracts\SalaryAllowanceRepositoryInterface;
use App\Repositories\Contracts\SalaryDeductionRepositoryInterface;
use App\Repositories\Contracts\SettingRepositoryInterface;
use App\Repositories\Contracts\SubscriptionPlanRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;

// Repository Implementations
use App\Repositories\Eloquent\JobPostRepository;
use App\Repositories\Eloquent\JobApplicationRepository;
use App\Repositories\Eloquent\AttendanceRepository;
use App\Repositories\Eloquent\AuditLogRepository;
use App\Repositories\Eloquent\CompanyDocumentRepository;
use App\Repositories\Eloquent\CompanyInvoiceRepository;
use App\Repositories\Eloquent\CompanyRepository;
use App\Repositories\Eloquent\CompanySubscriptionRepository;
use App\Repositories\Eloquent\GstFilingRepository;
use App\Repositories\Eloquent\LabourAdvanceRepository;
use App\Repositories\Eloquent\LabourDocumentRepository;
use App\Repositories\Eloquent\LabourOvertimeRepository;
use App\Repositories\Eloquent\LabourRepository;
use App\Repositories\Eloquent\LeaveRequestRepository;
use App\Repositories\Eloquent\NotificationRepository;
use App\Repositories\Eloquent\PaymentCredentialRepository;
use App\Repositories\Eloquent\PaymentRepository;
use App\Repositories\Eloquent\PfEsiFilingRepository;
use App\Repositories\Eloquent\RoleRepository;
use App\Repositories\Eloquent\SalaryRecordRepository;
use App\Repositories\Eloquent\SalaryAllowanceRepository;
use App\Repositories\Eloquent\SalaryDeductionRepository;
use App\Repositories\Eloquent\SettingRepository;
use App\Repositories\Eloquent\SubscriptionPlanRepository;
use App\Repositories\Eloquent\UserRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind repository interfaces to their implementations
        $this->app->bind(JobPostRepositoryInterface::class, JobPostRepository::class);
        $this->app->bind(JobApplicationRepositoryInterface::class, JobApplicationRepository::class);
        $this->app->bind(AttendanceRepositoryInterface::class, AttendanceRepository::class);
        $this->app->bind(AuditLogRepositoryInterface::class, AuditLogRepository::class);
        $this->app->bind(CompanyDocumentRepositoryInterface::class, CompanyDocumentRepository::class);
        $this->app->bind(CompanyInvoiceRepositoryInterface::class, CompanyInvoiceRepository::class);
        $this->app->bind(CompanyRepositoryInterface::class, CompanyRepository::class);
        $this->app->bind(CompanySubscriptionRepositoryInterface::class, CompanySubscriptionRepository::class);
        $this->app->bind(GstFilingRepositoryInterface::class, GstFilingRepository::class);
        $this->app->bind(LabourAdvanceRepositoryInterface::class, LabourAdvanceRepository::class);
        $this->app->bind(LabourDocumentRepositoryInterface::class, LabourDocumentRepository::class);
        $this->app->bind(LabourOvertimeRepositoryInterface::class, LabourOvertimeRepository::class);
        $this->app->bind(LabourRepositoryInterface::class, LabourRepository::class);
        $this->app->bind(LeaveRequestRepositoryInterface::class, LeaveRequestRepository::class);
        $this->app->bind(NotificationRepositoryInterface::class, NotificationRepository::class);
        $this->app->bind(PaymentCredentialRepositoryInterface::class, PaymentCredentialRepository::class);
        $this->app->bind(PaymentRepositoryInterface::class, PaymentRepository::class);
        $this->app->bind(PfEsiFilingRepositoryInterface::class, PfEsiFilingRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(SalaryRecordRepositoryInterface::class, SalaryRecordRepository::class);
        $this->app->bind(SalaryAllowanceRepositoryInterface::class, SalaryAllowanceRepository::class);
        $this->app->bind(SalaryDeductionRepositoryInterface::class, SalaryDeductionRepository::class);
        $this->app->bind(SettingRepositoryInterface::class, SettingRepository::class);
        $this->app->bind(SubscriptionPlanRepositoryInterface::class, SubscriptionPlanRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
