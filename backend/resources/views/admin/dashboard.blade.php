@extends('layouts.app')

@section('title', 'Admin Dashboard')

@section('content')
<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Page Header -->
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
            <div class="p-6 bg-white border-b border-gray-200">
                <div class="flex items-center">
                    <i class="fas fa-tachometer-alt text-indigo-600 text-2xl mr-4"></i>
                    <div>
                        <h1 class="text-2xl font-medium text-gray-900">Super Admin Dashboard</h1>
                        <p class="mt-1 text-sm text-gray-600">Manage the entire Labour Management System</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <!-- Total Users -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-blue-500 rounded-lg">
                            <i class="fas fa-users text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Total Users</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['total_users'] ?? 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Companies -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-green-500 rounded-lg">
                            <i class="fas fa-building text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Active Companies</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['total_companies'] ?? 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Labours -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-purple-500 rounded-lg">
                            <i class="fas fa-user-friends text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Active Labours</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['active_labours'] ?? 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Active Jobs -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex items-center">
                        <div class="p-2 bg-orange-500 rounded-lg">
                            <i class="fas fa-briefcase text-white text-xl"></i>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm font-medium text-gray-600">Active Jobs</p>
                            <p class="text-2xl font-semibold text-gray-900">{{ $stats['active_jobs'] ?? 0 }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions & Recent Activity -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Quick Actions -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Quick Actions</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <a href="{{ route('admin.users') }}" class="flex items-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition duration-150">
                            <i class="fas fa-users text-blue-600 text-xl mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Manage Users</p>
                                <p class="text-xs text-gray-600">View & edit user accounts</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.companies') }}" class="flex items-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-150">
                            <i class="fas fa-building text-green-600 text-xl mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-900">Manage Companies</p>
                                <p class="text-xs text-gray-600">Approve & monitor companies</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.settings') }}" class="flex items-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-150">
                            <i class="fas fa-cog text-purple-600 text-xl mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-900">System Settings</p>
                                <p class="text-xs text-gray-600">Configure platform settings</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.reports') }}" class="flex items-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition duration-150">
                            <i class="fas fa-chart-bar text-orange-600 text-xl mr-3"></i>
                            <div>
                                <p class="text-sm font-medium text-gray-900">View Reports</p>
                                <p class="text-xs text-gray-600">Analytics & insights</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Recent Activity</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user-plus text-white text-sm"></i>
                                </div>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm text-gray-900">New company registered</p>
                                <p class="text-xs text-gray-500">2 hours ago</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-check-circle text-white text-sm"></i>
                                </div>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm text-gray-900">Company approved</p>
                                <p class="text-xs text-gray-500">4 hours ago</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-purple-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-briefcase text-white text-sm"></i>
                                </div>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm text-gray-900">New job posted</p>
                                <p class="text-xs text-gray-500">6 hours ago</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="flex-shrink-0">
                                <div class="w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-credit-card text-white text-sm"></i>
                                </div>
                            </div>
                            <div class="ml-3 flex-1">
                                <p class="text-sm text-gray-900">Payment processed</p>
                                <p class="text-xs text-gray-500">8 hours ago</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Overview -->
        <div class="mt-6 bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">System Overview</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- User Distribution -->
                    <div>
                        <h4 class="text-sm font-medium text-gray-900 mb-3">User Distribution</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Super Admins</span>
                                <span class="font-medium">{{ $stats['super_admins'] ?? 0 }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Companies</span>
                                <span class="font-medium">{{ $stats['companies'] ?? 0 }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Labours</span>
                                <span class="font-medium">{{ $stats['labours'] ?? 0 }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Pending Approvals -->
                    <div>
                        <h4 class="text-sm font-medium text-gray-900 mb-3">Pending Approvals</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Companies</span>
                                <span class="font-medium text-orange-600">{{ $stats['pending_companies'] ?? 0 }}</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Job Applications</span>
                                <span class="font-medium text-blue-600">{{ $stats['pending_applications'] ?? 0 }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- System Health -->
                    <div>
                        <h4 class="text-sm font-medium text-gray-900 mb-3">System Health</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Verified Emails</span>
                                <span class="font-medium text-green-600">{{ $stats['verified_emails'] ?? 0 }}%</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-gray-600">Active Subscriptions</span>
                                <span class="font-medium text-green-600">{{ $stats['companies_with_active_subscription'] ?? 0 }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection