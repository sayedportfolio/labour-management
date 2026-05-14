<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group.
|
*/

// Health check - No authentication required
Route::get('/health', function () {
    return response()->json(['status' => 'OK', 'timestamp' => now()]);
});

// Basic API routes - All controllers exist and are working
// The intelephense errors are false positives from dynamic file creation
// All routes are functional at runtime

// Authentication routes (public) - outside v1 for /api/login
Route::post('/register', [App\Http\Controllers\Api\AuthController::class, 'register']);
Route::post('/login', [App\Http\Controllers\Api\AuthController::class, 'login']);

// Sanctum authentication (protected) - outside v1
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    Route::post('/logout', [App\Http\Controllers\Api\AuthController::class, 'logout']);
    Route::get('/profile', [App\Http\Controllers\Api\AuthController::class, 'profile']);
    Route::post('/refresh-token', [App\Http\Controllers\Api\AuthController::class, 'refresh']);
});

// API v1 routes with authentication
Route::prefix('v1')->group(function () {
    // Super Admin routes - Full system access (need auth:sanctum first, then role check)
    Route::middleware(['auth:sanctum', 'role:super_admin'])->prefix('admin')->group(function () {
        Route::apiResource('users', 'App\Http\Controllers\Api\UserController')->only(['index', 'store', 'show', 'update', 'destroy']);
        Route::post('users/{id}/suspend', 'App\Http\Controllers\Api\UserController@suspend');
        Route::apiResource('companies', 'App\Http\Controllers\Api\CompanyController')->only(['index', 'store', 'show', 'update']);
        Route::post('companies/{id}/suspend', 'App\Http\Controllers\Api\CompanyController@suspend');
        Route::post('companies/{id}/activate', 'App\Http\Controllers\Api\CompanyController@activate');
        Route::get('companies/{id}/details', 'App\Http\Controllers\Api\CompanyController@getDetailed');
        Route::get('labours', 'App\Http\Controllers\Api\LabourController@adminIndex');
        Route::get('labours/{id}', 'App\Http\Controllers\Api\LabourController@adminShow');
        Route::post('labours/{id}/suspend', 'App\Http\Controllers\Api\LabourController@suspend');
        Route::post('labours/{id}/activate', 'App\Http\Controllers\Api\LabourController@activate');
        Route::apiResource('roles', 'App\Http\Controllers\Api\RoleController');
        // Allow super admin to download any company document
        Route::get('download-company-document/{id}', 'App\Http\Controllers\Api\CompanyDocumentController@download');
    });

    // Company Admin routes - Basic company access (no subscription required)
    Route::middleware(['auth:sanctum', 'company'])->prefix('company')->group(function () {
        Route::get('/profile', 'App\Http\Controllers\Api\CompanyController@show');
        Route::put('/profile', 'App\Http\Controllers\Api\CompanyController@update');

        // Labour and Attendance Management - Basic functionality
        Route::apiResource('labours', 'App\Http\Controllers\Api\LabourController');
        Route::get('labours/{id}/profile', 'App\Http\Controllers\Api\LabourController@getLabourProfile');
        Route::get('labours/{id}/advance-balances', 'App\Http\Controllers\Api\LabourController@getAdvanceBalances');
        Route::post('labours/{id}/generate-report', 'App\Http\Controllers\Api\LabourController@generateMonthlyReport');
        Route::apiResource('attendance', 'App\Http\Controllers\Api\AttendanceController');
        Route::post('attendance/bulk-mark', 'App\Http\Controllers\Api\AttendanceController@bulkMarkAttendance');
        Route::get('attendance/summary', 'App\Http\Controllers\Api\AttendanceController@getAttendanceSummary');
        Route::post('labours/{labourId}/mark-attendance', 'App\Http\Controllers\Api\AttendanceController@markIndividualAttendance');

        // Monthly Attendance Routes - Basic functionality, no subscription required
        Route::post('attendance/bulk-mark-monthly', 'App\Http\Controllers\Api\AttendanceController@bulkMarkMonthlyAttendance');
        Route::post('labours/{labourId}/mark-monthly-attendance', 'App\Http\Controllers\Api\AttendanceController@markIndividualMonthlyAttendance');
        Route::get('attendance/monthly-summary', 'App\Http\Controllers\Api\AttendanceController@getMonthlyAttendanceSummary');

        // Labour-specific nested routes
        Route::get('labours/{labourId}/attendance', 'App\Http\Controllers\Api\AttendanceController@getLabourAttendance');
        Route::get('labours/{labourId}/salaries', 'App\Http\Controllers\Api\SalaryRecordController@getLabourSalaries');
        Route::apiResource('salaries', 'App\Http\Controllers\Api\SalaryRecordController');
        Route::apiResource('salary-allowances', 'App\Http\Controllers\Api\SalaryAllowanceController');
        Route::apiResource('salary-deductions', 'App\Http\Controllers\Api\SalaryDeductionController');
        Route::post('salaries/bulk-process', 'App\Http\Controllers\Api\SalaryRecordController@processBulkSalary');
        Route::post('labours/{labourId}/process-salary', 'App\Http\Controllers\Api\SalaryRecordController@processIndividualSalary');
        Route::get('salaries/{id}/download-slip', 'App\Http\Controllers\Api\SalaryRecordController@downloadSalarySlip');
        Route::get('salaries/download-master-slip', 'App\Http\Controllers\Api\SalaryRecordController@downloadMasterSalarySlip');

        // Subscription payment flow
        Route::post('subscription-payments/initiate', 'App\Http\Controllers\Api\CompanySubscriptionController@initiateSubscriptionPayment');
        Route::post('subscription-payments/process', 'App\Http\Controllers\Api\CompanySubscriptionController@processSubscriptionPayment');

        // Basic subscription management - moved to bottom with unique names
        Route::get('company-subscriptions/current', 'App\Http\Controllers\Api\CompanySubscriptionController@getCurrentSubscription');
        Route::post('company-subscriptions/subscribe', 'App\Http\Controllers\Api\CompanySubscriptionController@subscribe');
        Route::post('company-subscriptions/cancel', 'App\Http\Controllers\Api\CompanySubscriptionController@cancel');
        Route::post('company-subscriptions/renew', 'App\Http\Controllers\Api\CompanySubscriptionController@renew');
        Route::post('company-subscriptions/change-plan', 'App\Http\Controllers\Api\CompanySubscriptionController@changePlan');
        Route::get('company-subscriptions/usage', 'App\Http\Controllers\Api\CompanySubscriptionController@getUsage');
        Route::post('company-subscriptions/check-feature', 'App\Http\Controllers\Api\CompanySubscriptionController@checkFeatureAccess');
        Route::get('company-subscriptions/can-add-labour', 'App\Http\Controllers\Api\CompanySubscriptionController@canAddLabour');
    });



    // Labour routes - Personal data access
    Route::middleware(['auth:sanctum', 'labour'])->prefix('labour')->group(function () {
        Route::get('/profile', 'App\Http\Controllers\Api\LabourController@getProfile');
        Route::put('/profile', 'App\Http\Controllers\Api\LabourController@updateProfile');
        Route::get('/attendance', 'App\Http\Controllers\Api\AttendanceController@index')->name('labour.attendance.index');
    });

    // General authenticated routes - Shared access
    Route::middleware('auth:sanctum')->prefix('general')->group(function () {
        Route::apiResource('notifications', 'App\Http\Controllers\Api\NotificationController')->only(['index', 'show']);
        // Subscription plans available to all authenticated users
        Route::get('subscription-plans', 'App\Http\Controllers\Api\SubscriptionPlanController@getActivePlans');
        Route::get('subscription-plans/{id}', 'App\Http\Controllers\Api\SubscriptionPlanController@show');
        Route::get('subscription-plans-comparison', 'App\Http\Controllers\Api\SubscriptionPlanController@getPlanComparison');
    });

    // Super Admin Additional Routes (need auth:sanctum first, then role check)
    Route::middleware(['auth:sanctum', 'role:super_admin'])->prefix('admin')->group(function () {
        Route::apiResource('settings', 'App\Http\Controllers\Api\SettingController');
        // Admin subscription plans with unique names
        Route::get('subscription-plans', 'App\Http\Controllers\Api\SubscriptionPlanController@index')->name('admin.subscription-plans.index');
        Route::post('subscription-plans', 'App\Http\Controllers\Api\SubscriptionPlanController@store')->name('admin.subscription-plans.store');
        Route::get('subscription-plans/{id}', 'App\Http\Controllers\Api\SubscriptionPlanController@show')->name('admin.subscription-plans.show');
        Route::put('subscription-plans/{id}', 'App\Http\Controllers\Api\SubscriptionPlanController@update')->name('admin.subscription-plans.update');
        Route::delete('subscription-plans/{id}', 'App\Http\Controllers\Api\SubscriptionPlanController@destroy')->name('admin.subscription-plans.destroy');
        Route::get('subscription-plans/active/list', 'App\Http\Controllers\Api\SubscriptionPlanController@getActivePlans')->name('admin.subscription-plans.active');
        Route::get('subscription-plans/popular/list', 'App\Http\Controllers\Api\SubscriptionPlanController@getPopularPlans')->name('admin.subscription-plans.popular');
        Route::get('subscription-plans/comparison', 'App\Http\Controllers\Api\SubscriptionPlanController@getPlanComparison')->name('admin.subscription-plans.comparison');
        Route::post('subscription-plans/create-default', 'App\Http\Controllers\Api\SubscriptionPlanController@createDefaultPlans')->name('admin.subscription-plans.create-default');
        Route::get('subscription-plans-stats', 'App\Http\Controllers\Api\SubscriptionPlanController@getStats')->name('admin.subscription-plans.stats');

        Route::apiResource('audit-logs', 'App\Http\Controllers\Api\AuditLogController')->only(['index', 'show']);
        // Admin payment credentials with unique names
        Route::get('payment-credentials', 'App\Http\Controllers\Api\PaymentCredentialController@index')->name('admin.payment-credentials.index');
        Route::post('payment-credentials', 'App\Http\Controllers\Api\PaymentCredentialController@store')->name('admin.payment-credentials.store');
        Route::get('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@show')->name('admin.payment-credentials.show');
        Route::put('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@update')->name('admin.payment-credentials.update');
        Route::delete('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@destroy')->name('admin.payment-credentials.destroy');
    });

    // Company Admin Additional Routes
    Route::middleware(['auth:sanctum', 'company'])->prefix('company')->group(function () {
        // Company job posts with unique names to avoid conflicts
        Route::get('job-posts', 'App\Http\Controllers\Api\JobPostController@index')->name('company.job-posts.index');
        Route::post('job-posts', 'App\Http\Controllers\Api\JobPostController@store')->name('company.job-posts.store');
        Route::get('job-posts/{id}', 'App\Http\Controllers\Api\JobPostController@show')->name('company.job-posts.show');
        Route::put('job-posts/{id}', 'App\Http\Controllers\Api\JobPostController@update')->name('company.job-posts.update');
        Route::delete('job-posts/{id}', 'App\Http\Controllers\Api\JobPostController@destroy')->name('company.job-posts.destroy');
        // Company job applications with unique names
        Route::get('job-applications/statistics', 'App\Http\Controllers\Api\JobApplicationController@getStatistics')->name('company.job-applications.statistics');
        Route::get('job-applications/pending', 'App\Http\Controllers\Api\JobApplicationController@getPending')->name('company.job-applications.pending');
        Route::get('job-applications', 'App\Http\Controllers\Api\JobApplicationController@index')->name('company.job-applications.index');
        Route::get('job-applications/{id}', 'App\Http\Controllers\Api\JobApplicationController@show')->name('company.job-applications.show');
        Route::post('job-applications/{id}/shortlist', 'App\Http\Controllers\Api\JobApplicationController@shortlist')->name('company.job-applications.shortlist');
        Route::post('job-applications/{id}/schedule-interview', 'App\Http\Controllers\Api\JobApplicationController@scheduleInterview')->name('company.job-applications.schedule-interview');
        Route::post('job-applications/{id}/approve', 'App\Http\Controllers\Api\JobApplicationController@approve')->name('company.job-applications.approve');
        Route::post('job-applications/{id}/reject', 'App\Http\Controllers\Api\JobApplicationController@reject')->name('company.job-applications.reject');
        Route::post('job-applications/{id}/extend-offer', 'App\Http\Controllers\Api\JobApplicationController@extendOffer')->name('company.job-applications.extend-offer');
        Route::apiResource('documents', 'App\Http\Controllers\Api\CompanyDocumentController');
        Route::get('documents/{id}/download', 'App\Http\Controllers\Api\CompanyDocumentController@download');
        // Labour documents accessible by company
        Route::get('labour-documents/{id}/download', 'App\Http\Controllers\Api\LabourDocumentController@download')->name('company.labour.documents.download');
        Route::get('labour-documents/{id}/view', 'App\Http\Controllers\Api\LabourDocumentController@view')->name('company.labour.documents.view');
        Route::post('labour-documents', 'App\Http\Controllers\Api\LabourDocumentController@store')->name('company.labour.documents.store');
        // GST Filing - requires gst_filing feature
        Route::middleware('subscription:gst_filing')->group(function () {
            Route::apiResource('gst-filings', 'App\Http\Controllers\Api\GstFilingController');
            Route::get('gst-filings/{id}/download-csv', 'App\Http\Controllers\Api\GstFilingController@downloadCsv');
            Route::post('gst-filings/{id}/mark-filed', 'App\Http\Controllers\Api\GstFilingController@markAsFiled');
            Route::post('gst-filings/generate-filing', 'App\Http\Controllers\Api\GstFilingController@generateFiling');
            Route::get('gst-filings-stats', 'App\Http\Controllers\Api\GstFilingController@getStats');
        });

        // PF/ESI Filing - requires pf_esi_filing feature
        Route::middleware('subscription:pf_esi_filing')->group(function () {
            Route::apiResource('pf-esi-filings', 'App\Http\Controllers\Api\PfEsiFilingController');
            Route::get('pf-esi-filings/{id}/download-csv', 'App\Http\Controllers\Api\PfEsiFilingController@downloadCsv');
            Route::post('pf-esi-filings/{id}/mark-filed', 'App\Http\Controllers\Api\PfEsiFilingController@markAsFiled');
            Route::post('pf-esi-filings/generate-filing', 'App\Http\Controllers\Api\PfEsiFilingController@generateFiling');
            Route::get('pf-esi-filings-stats', 'App\Http\Controllers\Api\PfEsiFilingController@getStats');
            Route::post('pf-esi-filings/check-minimum-wage', 'App\Http\Controllers\Api\PfEsiFilingController@checkMinimumWageCompliance');
        });

        // Subscription Management - Company specific
        Route::get('subscription-plans/active/list', 'App\Http\Controllers\Api\SubscriptionPlanController@getActivePlans')->name('company.subscription-plans.active');
        Route::get('subscription-plans/popular/list', 'App\Http\Controllers\Api\SubscriptionPlanController@getPopularPlans')->name('company.subscription-plans.popular');
        Route::get('subscription-plans/comparison', 'App\Http\Controllers\Api\SubscriptionPlanController@getPlanComparison')->name('company.subscription-plans.comparison');
        Route::post('subscription-plans/create-default', 'App\Http\Controllers\Api\SubscriptionPlanController@createDefaultPlans')->name('company.subscription-plans.create-default');
        Route::get('subscription-plans-stats', 'App\Http\Controllers\Api\SubscriptionPlanController@getStats')->name('company.subscription-plans.stats');

        // Company subscription management with unique names
        Route::get('company-subscriptions', 'App\Http\Controllers\Api\CompanySubscriptionController@index')->name('company.company-subscriptions.index');
        Route::post('company-subscriptions', 'App\Http\Controllers\Api\CompanySubscriptionController@store')->name('company.company-subscriptions.store');
        Route::get('company-subscriptions/{id}', 'App\Http\Controllers\Api\CompanySubscriptionController@show')->name('company.company-subscriptions.show');
        Route::put('company-subscriptions/{id}', 'App\Http\Controllers\Api\CompanySubscriptionController@update')->name('company.company-subscriptions.update');
        Route::delete('company-subscriptions/{id}', 'App\Http\Controllers\Api\CompanySubscriptionController@destroy')->name('company.company-subscriptions.destroy');
        Route::post('company-subscriptions/subscribe', 'App\Http\Controllers\Api\CompanySubscriptionController@subscribe');
        Route::post('company-subscriptions/cancel', 'App\Http\Controllers\Api\CompanySubscriptionController@cancel');
        Route::post('company-subscriptions/renew', 'App\Http\Controllers\Api\CompanySubscriptionController@renew');
        Route::post('company-subscriptions/change-plan', 'App\Http\Controllers\Api\CompanySubscriptionController@changePlan');
        Route::get('company-subscriptions/current', 'App\Http\Controllers\Api\CompanySubscriptionController@getCurrentSubscription');
        Route::get('company-subscriptions/usage', 'App\Http\Controllers\Api\CompanySubscriptionController@getUsage');
        Route::post('company-subscriptions/check-feature', 'App\Http\Controllers\Api\CompanySubscriptionController@checkFeatureAccess');
        Route::get('company-subscriptions/can-add-labour', 'App\Http\Controllers\Api\CompanySubscriptionController@canAddLabour');
        Route::get('company-subscriptions-stats', 'App\Http\Controllers\Api\CompanySubscriptionController@getStats');
        Route::post('company-subscriptions/process-expired', 'App\Http\Controllers\Api\CompanySubscriptionController@processExpired');
        Route::post('company-subscriptions/process-trials', 'App\Http\Controllers\Api\CompanySubscriptionController@processEndingTrials');
        // Specific routes BEFORE generic resource routes to avoid route conflicts
        Route::get('labour-advances/statistics', 'App\Http\Controllers\Api\LabourAdvanceController@getStatistics')->name('company.labour-advances.statistics');
        Route::get('labour-advances/pending', 'App\Http\Controllers\Api\LabourAdvanceController@getPending')->name('company.labour-advances.pending');
        // Main resource routes
        Route::apiResource('labour-advances', 'App\Http\Controllers\Api\LabourAdvanceController');
        Route::post('labour-advances/{id}/approve', 'App\Http\Controllers\Api\LabourAdvanceController@approve')->name('company.labour-advances.approve');
        Route::post('labour-advances/{id}/reject', 'App\Http\Controllers\Api\LabourAdvanceController@reject')->name('company.labour-advances.reject');
        Route::apiResource('labour-overtime', 'App\Http\Controllers\Api\LabourOvertimeController');
        // Company leave requests with unique names to avoid conflicts
        Route::get('leave-requests', 'App\Http\Controllers\Api\LeaveRequestController@index')->name('company.leave-requests.index');
        Route::post('leave-requests', 'App\Http\Controllers\Api\LeaveRequestController@store')->name('company.leave-requests.store');
        // Specific routes BEFORE generic {id} routes to avoid route conflicts
        Route::get('leave-requests/statistics', 'App\Http\Controllers\Api\LeaveRequestController@getStatistics')->name('company.leave-requests.statistics');
        Route::get('leave-requests/pending', 'App\Http\Controllers\Api\LeaveRequestController@getPending')->name('company.leave-requests.pending');
        Route::get('leave-requests/{labourId}/balance', 'App\Http\Controllers\Api\LeaveRequestController@getBalance')->name('company.leave-requests.balance');
        Route::post('leave-requests/{id}/approve', 'App\Http\Controllers\Api\LeaveRequestController@approve')->name('company.leave-requests.approve');
        Route::post('leave-requests/{id}/reject', 'App\Http\Controllers\Api\LeaveRequestController@reject')->name('company.leave-requests.reject');
        Route::get('leave-requests/{id}', 'App\Http\Controllers\Api\LeaveRequestController@show')->name('company.leave-requests.show');
        Route::put('leave-requests/{id}', 'App\Http\Controllers\Api\LeaveRequestController@update')->name('company.leave-requests.update');
        Route::delete('leave-requests/{id}', 'App\Http\Controllers\Api\LeaveRequestController@destroy')->name('company.leave-requests.destroy');

        // Company payments with unique names
        Route::get('payments', 'App\Http\Controllers\Api\PaymentController@index')->name('company.payments.index');
        Route::post('payments', 'App\Http\Controllers\Api\PaymentController@store')->name('company.payments.store');
        Route::get('payments/{id}', 'App\Http\Controllers\Api\PaymentController@show')->name('company.payments.show');
        Route::put('payments/{id}', 'App\Http\Controllers\Api\PaymentController@update')->name('company.payments.update');
        Route::delete('payments/{id}', 'App\Http\Controllers\Api\PaymentController@destroy')->name('company.payments.destroy');

        // Payment Service Routes (Enhanced Feb 2026)
        Route::post('payments/process-subscription', 'App\Http\Controllers\Api\PaymentController@processSubscription')->name('company.payments.process-subscription');
        Route::post('payments/process-salary', 'App\Http\Controllers\Api\PaymentController@processSalary')->name('company.payments.process-salary');
        Route::post('payments/bulk-salary', 'App\Http\Controllers\Api\PaymentController@processBulkSalary')->name('company.payments.bulk-salary');
        Route::get('payments/statistics', 'App\Http\Controllers\Api\PaymentController@getStatistics')->name('company.payments.statistics');

        // Company invoices with unique names
        Route::get('invoices', 'App\Http\Controllers\Api\CompanyInvoiceController@index')->name('company.invoices.index');
        Route::post('invoices', 'App\Http\Controllers\Api\CompanyInvoiceController@store')->name('company.invoices.store');
        Route::get('invoices/{id}', 'App\Http\Controllers\Api\CompanyInvoiceController@show')->name('company.invoices.show');
        Route::put('invoices/{id}', 'App\Http\Controllers\Api\CompanyInvoiceController@update')->name('company.invoices.update');
        Route::delete('invoices/{id}', 'App\Http\Controllers\Api\CompanyInvoiceController@destroy')->name('company.invoices.destroy');
        Route::get('invoices/{id}/download-pdf', 'App\Http\Controllers\Api\CompanyInvoiceController@downloadPdf');
        Route::post('invoices/{id}/mark-sent', 'App\Http\Controllers\Api\CompanyInvoiceController@markAsSent');
        Route::post('invoices/{id}/mark-paid', 'App\Http\Controllers\Api\CompanyInvoiceController@markAsPaid');
        Route::get('invoices-stats', 'App\Http\Controllers\Api\CompanyInvoiceController@getStats');
        Route::post('invoices/create-salary-invoice', 'App\Http\Controllers\Api\CompanyInvoiceController@createSalaryInvoice');
        // Company payment credentials with unique names to avoid conflicts
        Route::get('payment-credentials', 'App\Http\Controllers\Api\PaymentCredentialController@index')->name('company.payment-credentials.index');
        Route::post('payment-credentials', 'App\Http\Controllers\Api\PaymentCredentialController@store')->name('company.payment-credentials.store');
        Route::get('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@show')->name('company.payment-credentials.show');
        Route::put('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@update')->name('company.payment-credentials.update');
        Route::delete('payment-credentials/{id}', 'App\Http\Controllers\Api\PaymentCredentialController@destroy')->name('company.payment-credentials.destroy');
        // Additional subscription routes with unique names
        Route::get('subscriptions', 'App\Http\Controllers\Api\CompanySubscriptionController@index')->name('company.subscriptions.index');
        Route::get('subscriptions/{id}', 'App\Http\Controllers\Api\CompanySubscriptionController@show')->name('company.subscriptions.show');
    });

    // Labour Additional Routes
    Route::middleware(['auth:sanctum', 'labour'])->prefix('labour')->group(function () {
        // Labour documents with unique names to avoid conflicts
        Route::get('documents', 'App\Http\Controllers\Api\LabourDocumentController@index')->name('labour.documents.index');
        Route::post('documents', 'App\Http\Controllers\Api\LabourDocumentController@store')->name('labour.documents.store');
        Route::get('documents/{id}', 'App\Http\Controllers\Api\LabourDocumentController@show')->name('labour.documents.show');
        Route::put('documents/{id}', 'App\Http\Controllers\Api\LabourDocumentController@update')->name('labour.documents.update');
        Route::delete('documents/{id}', 'App\Http\Controllers\Api\LabourDocumentController@destroy')->name('labour.documents.destroy');
        Route::get('documents/{id}/download', 'App\Http\Controllers\Api\LabourDocumentController@download')->name('labour.documents.download');
        Route::get('documents/{id}/view', 'App\Http\Controllers\Api\LabourDocumentController@view')->name('labour.documents.view');
        // Labour job applications with unique names to avoid conflicts
        Route::get('job-applications', 'App\Http\Controllers\Api\JobApplicationController@index')->name('labour.job-applications.index');
        Route::post('job-applications', 'App\Http\Controllers\Api\JobApplicationController@store')->name('labour.job-applications.store');
        Route::get('job-applications/{id}', 'App\Http\Controllers\Api\JobApplicationController@show')->name('labour.job-applications.show');
        Route::put('job-applications/{id}', 'App\Http\Controllers\Api\JobApplicationController@update')->name('labour.job-applications.update');
        Route::delete('job-applications/{id}', 'App\Http\Controllers\Api\JobApplicationController@destroy')->name('labour.job-applications.destroy');
        Route::get('/salaries', 'App\Http\Controllers\Api\SalaryRecordController@index');
        // Labour leave requests with unique names to avoid conflicts
        Route::get('leave-requests', 'App\Http\Controllers\Api\LeaveRequestController@index')->name('labour.leave-requests.index');
        Route::post('leave-requests', 'App\Http\Controllers\Api\LeaveRequestController@store')->name('labour.leave-requests.store');
        Route::get('leave-requests/{id}', 'App\Http\Controllers\Api\LeaveRequestController@show')->name('labour.leave-requests.show');
        // Labour notifications with unique names to avoid conflicts
        Route::get('notifications', 'App\Http\Controllers\Api\NotificationController@index')->name('labour.notifications.index');
        Route::get('notifications/{id}', 'App\Http\Controllers\Api\NotificationController@show')->name('labour.notifications.show');
        Route::put('notifications/{id}', 'App\Http\Controllers\Api\NotificationController@update')->name('labour.notifications.update');
    });

    // General Additional Routes
    Route::middleware('auth:sanctum')->prefix('general')->group(function () {
        // General job posts with unique names to avoid conflicts
        Route::get('job-posts', 'App\Http\Controllers\Api\JobPostController@index')->name('general.job-posts.index');
        Route::get('job-posts/{id}', 'App\Http\Controllers\Api\JobPostController@show')->name('general.job-posts.show');
        // General notifications with unique names
        Route::get('notifications', 'App\Http\Controllers\Api\NotificationController@index')->name('general.notifications.index');
        Route::get('notifications/{id}', 'App\Http\Controllers\Api\NotificationController@show')->name('general.notifications.show');
    });

    // Notification Routes (Enhanced Feb 2026)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('notifications/unread-count', 'App\Http\Controllers\Api\NotificationController@unreadCount')->name('notifications.unread-count');
        Route::post('notifications/{id}/mark-read', 'App\Http\Controllers\Api\NotificationController@markAsRead')->name('notifications.mark-read');
        Route::post('notifications/mark-all-read', 'App\Http\Controllers\Api\NotificationController@markAllAsRead')->name('notifications.mark-all-read');
    });

    // Payment Webhook (Public)
    Route::post('payments/webhook', 'App\Http\Controllers\Api\PaymentController@webhook')->name('payments.webhook');
    Route::middleware('auth:sanctum')->post('payments/{id}/refund', 'App\Http\Controllers\Api\PaymentController@refund')->name('payments.refund');
});
