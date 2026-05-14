<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Contracts\AttendanceServiceInterface;
use App\Services\Contracts\AuditLogServiceInterface;
use App\Services\Contracts\CompanyServiceInterface;
use App\Services\Contracts\CompanyInvoiceServiceInterface;
use App\Services\Contracts\CompanyDocumentServiceInterface;
use App\Services\Contracts\CompanySubscriptionServiceInterface;
use App\Services\Contracts\GstFilingServiceInterface;
use App\Services\Contracts\JobApplicationServiceInterface;
use App\Services\Contracts\JobPostServiceInterface;
use App\Services\Contracts\LabourServiceInterface;
use App\Services\Contracts\LabourAdvanceServiceInterface;
use App\Services\Contracts\LabourDocumentServiceInterface;
use App\Services\Contracts\LabourOvertimeServiceInterface;
use App\Services\Contracts\LeaveRequestServiceInterface;
use App\Services\Contracts\NotificationServiceInterface;
use App\Services\Contracts\PaymentServiceInterface;
use App\Services\Contracts\PaymentCredentialServiceInterface;
use App\Services\Contracts\PfEsiFilingServiceInterface;
use App\Services\Contracts\RoleServiceInterface;
use App\Services\Contracts\SalaryRecordServiceInterface;
use App\Services\Contracts\SalaryAllowanceServiceInterface;
use App\Services\Contracts\SalaryDeductionServiceInterface;
use App\Services\Contracts\SettingServiceInterface;
use App\Services\Contracts\SubscriptionPlanServiceInterface;
use App\Services\Contracts\UserServiceInterface;
use App\Services\AttendanceService;
use App\Services\AuditLogService;
use App\Services\CompanyService;
use App\Services\CompanyInvoiceService;
use App\Services\CompanyDocumentService;
use App\Services\CompanySubscriptionService;
use App\Services\GstFilingService;
use App\Services\JobApplicationService;
use App\Services\JobPostService;
use App\Services\LabourService;
use App\Services\LabourAdvanceService;
use App\Services\LabourDocumentService;
use App\Services\LabourOvertimeService;
use App\Services\LeaveRequestService;
use App\Services\NotificationService;
use App\Services\PaymentService;
use App\Services\PaymentCredentialService;
use App\Services\PfEsiFilingService;
use App\Services\RoleService;
use App\Services\SalaryRecordService;
use App\Services\SalaryAllowanceService;
use App\Services\SalaryDeductionService;
use App\Services\SettingService;
use App\Services\SubscriptionPlanService;
use App\Services\UserService;

class ServiceServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Bind service interfaces to their implementations
        $this->app->bind(AttendanceServiceInterface::class, AttendanceService::class);
        $this->app->bind(AuditLogServiceInterface::class, AuditLogService::class);
        $this->app->bind(CompanyServiceInterface::class, CompanyService::class);
        $this->app->bind(CompanyInvoiceServiceInterface::class, CompanyInvoiceService::class);
        $this->app->bind(CompanyDocumentServiceInterface::class, CompanyDocumentService::class);
        $this->app->bind(CompanySubscriptionServiceInterface::class, CompanySubscriptionService::class);
        $this->app->bind(GstFilingServiceInterface::class, GstFilingService::class);
        $this->app->bind(JobApplicationServiceInterface::class, JobApplicationService::class);
        $this->app->bind(JobPostServiceInterface::class, JobPostService::class);
        $this->app->bind(LabourServiceInterface::class, LabourService::class);
        $this->app->bind(LabourAdvanceServiceInterface::class, LabourAdvanceService::class);
        $this->app->bind(LabourDocumentServiceInterface::class, LabourDocumentService::class);
        $this->app->bind(LabourOvertimeServiceInterface::class, LabourOvertimeService::class);
        $this->app->bind(LeaveRequestServiceInterface::class, LeaveRequestService::class);
        $this->app->bind(NotificationServiceInterface::class, NotificationService::class);
        $this->app->bind(PaymentServiceInterface::class, PaymentService::class);
        $this->app->bind(PaymentCredentialServiceInterface::class, PaymentCredentialService::class);
        $this->app->bind(PfEsiFilingServiceInterface::class, PfEsiFilingService::class);
        $this->app->bind(RoleServiceInterface::class, RoleService::class);
        $this->app->bind(SalaryRecordServiceInterface::class, SalaryRecordService::class);
        $this->app->bind(SalaryAllowanceServiceInterface::class, SalaryAllowanceService::class);
        $this->app->bind(SalaryDeductionServiceInterface::class, SalaryDeductionService::class);
        $this->app->bind(SettingServiceInterface::class, SettingService::class);
        $this->app->bind(SubscriptionPlanServiceInterface::class, SubscriptionPlanService::class);
        $this->app->bind(UserServiceInterface::class, UserService::class);
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
