<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Landing Page Routes
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy.policy');

Route::get('/contact', function () {
    return view('contact');
})->name('contact');

// Authentication Routes
Route::get('/login', [App\Presentation\Http\Controllers\Web\Auth\LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [App\Presentation\Http\Controllers\Web\Auth\LoginController::class, 'login']);
Route::post('/logout', [App\Presentation\Http\Controllers\Web\Auth\LoginController::class, 'logout'])->name('logout');

// Registration Routes
Route::get('/register', [App\Http\Controllers\Auth\RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Auth\RegisterController::class, 'register'])->name('register.post');

// Email Verification Routes
Route::get('/email/verify', [App\Presentation\Http\Controllers\Web\Auth\RegisterController::class, 'showVerificationNotice'])->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', [App\Presentation\Http\Controllers\Web\Auth\RegisterController::class, 'verifyEmail'])->middleware(['auth', 'signed'])->name('verification.verify');

// Password Reset Routes (Laravel default)
Route::get('/forgot-password', function () {
    return view('auth.forgot-password');
})->middleware('guest')->name('password.request');

// Protected Routes
Route::middleware('auth')->group(function () {
    // Super Admin Routes
    Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
        Route::get('/dashboard', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'users'])->name('users');
        Route::get('/users/{userId}', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'showUser'])->name('users.show');
        Route::patch('/users/{userId}/toggle', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'toggleUserStatus'])->name('users.toggle');
        Route::get('/companies', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'companies'])->name('companies');
        Route::patch('/companies/{companyId}/toggle', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'toggleCompanyStatus'])->name('companies.toggle');
        Route::get('/settings', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'settings'])->name('settings');
        Route::get('/reports', [App\Presentation\Http\Controllers\Web\Dashboard\SuperAdminDashboardController::class, 'reports'])->name('reports');
    });

    // Company Routes
    Route::prefix('company')->name('company.')->middleware('auth')->group(function () {
        Route::get('/dashboard', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'profile'])->name('profile');
        Route::post('/profile', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('/labours', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'labours'])->name('labours');
        Route::get('/labours/create', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'createLabour'])->name('labours.create');
        Route::post('/labours', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'storeLabour'])->name('labours.store');
        Route::get('/jobs', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/create', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'createJob'])->name('jobs.create');
        Route::post('/jobs', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'storeJob'])->name('jobs.store');
        Route::get('/jobs/{jobId}/applications', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'jobApplications'])->name('jobs.applications');
        Route::patch('/jobs/{jobId}/applications/{applicationId}', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'updateApplicationStatus'])->name('jobs.applications.update');
        Route::get('/settings', [App\Presentation\Http\Controllers\Web\Dashboard\CompanyDashboardController::class, 'settings'])->name('settings');
    });

    // Labour Routes
    Route::prefix('labour')->name('labour.')->middleware('auth')->group(function () {
        Route::get('/dashboard', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'profile'])->name('profile');
        Route::post('/profile', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::get('/jobs', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'jobs'])->name('jobs');
        Route::get('/jobs/{jobId}', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'showJob'])->name('jobs.show');
        Route::post('/jobs/{jobId}/apply', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'applyForJob'])->name('jobs.apply');
        Route::get('/applications', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'applications'])->name('applications');
        Route::get('/employment-history', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'employmentHistory'])->name('employment.history');
        Route::get('/settings', [App\Presentation\Http\Controllers\Web\Dashboard\LabourDashboardController::class, 'settings'])->name('settings');
    });

    // Fallback Dashboard Route
    Route::get('/dashboard', function () {
        $user = Auth::user();
        switch ($user->role) {
            case 'super_admin':
                return redirect()->route('admin.dashboard');
            case 'company':
                return redirect()->route('company.dashboard');
            case 'labour':
                return redirect()->route('labour.dashboard');
            default:
                return view('dashboard');
        }
    })->name('dashboard');
});
