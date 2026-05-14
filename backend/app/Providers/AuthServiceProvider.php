<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\Attendance;
use App\Models\SalaryRecord;
use App\Models\Role;
use App\Models\AuditLog;
use App\Models\CompanyDocument;
use App\Models\CompanySubscription;
use App\Models\GstFiling;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\LabourAdvance;
use App\Models\LabourDocument;
use App\Models\LabourOvertime;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\PaymentCredential;
use App\Models\PfEsiFiling;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Policies\UserPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\LabourPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\SalaryRecordPolicy;
use App\Policies\RolePolicy;
use App\Policies\AuditLogPolicy;
use App\Policies\CompanyDocumentPolicy;
use App\Policies\CompanySubscriptionPolicy;
use App\Policies\GstFilingPolicy;
use App\Policies\JobApplicationPolicy;
use App\Policies\JobPostPolicy;
use App\Policies\LabourAdvancePolicy;
use App\Policies\LabourDocumentPolicy;
use App\Policies\LabourOvertimePolicy;
use App\Policies\LeaveRequestPolicy;
use App\Policies\NotificationPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PaymentCredentialPolicy;
use App\Policies\PfEsiFilingPolicy;
use App\Policies\SettingPolicy;
use App\Policies\SubscriptionPlanPolicy;
use App\Policies\SalaryAllowancePolicy;
use App\Policies\SalaryDeductionPolicy;
use App\Models\SalaryAllowance;
use App\Models\SalaryDeduction;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Company::class => CompanyPolicy::class,
        Labour::class => LabourPolicy::class,
        Attendance::class => AttendancePolicy::class,
        SalaryRecord::class => SalaryRecordPolicy::class,
        Role::class => RolePolicy::class,
        AuditLog::class => AuditLogPolicy::class,
        CompanyDocument::class => CompanyDocumentPolicy::class,
        CompanySubscription::class => CompanySubscriptionPolicy::class,
        GstFiling::class => GstFilingPolicy::class,
        JobApplication::class => JobApplicationPolicy::class,
        JobPost::class => JobPostPolicy::class,
        LabourAdvance::class => LabourAdvancePolicy::class,
        LabourDocument::class => LabourDocumentPolicy::class,
        LabourOvertime::class => LabourOvertimePolicy::class,
        LeaveRequest::class => LeaveRequestPolicy::class,
        Notification::class => NotificationPolicy::class,
        Payment::class => PaymentPolicy::class,
        PaymentCredential::class => PaymentCredentialPolicy::class,
        PfEsiFiling::class => PfEsiFilingPolicy::class,
        Setting::class => SettingPolicy::class,
        SubscriptionPlan::class => SubscriptionPlanPolicy::class,
        SalaryAllowance::class => SalaryAllowancePolicy::class,
        SalaryDeduction::class => SalaryDeductionPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Additional gates can be defined here
    }
}
