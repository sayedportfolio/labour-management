<?php

namespace App\Providers;

use App\Models\User;
use App\Models\Company;
use App\Models\Labour;
use App\Models\Role;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {


        // Register Observers
        User::observe(\App\Observers\UserObserver::class);
        Company::observe(\App\Observers\CompanyObserver::class);
        Labour::observe(\App\Observers\LabourObserver::class);
        Role::observe(\App\Observers\RoleObserver::class);
    }
}
