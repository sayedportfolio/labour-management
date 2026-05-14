<?php

namespace App\Policies;

use App\Models\SalaryDeduction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SalaryDeductionPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manage_payroll') || $user->hasPermission('view_salary');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, SalaryDeduction $salaryDeduction): bool
    {
        if ($user->hasPermission('manage_payroll')) {
            // Check if company admin can view deductions from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $salaryDeduction->company_id === $user->company->id;
            }
            return true;
        }

        // Labour can view their own salary records
        return $user->hasPermission('view_salary');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, SalaryDeduction $salaryDeduction): bool
    {
        if ($user->hasPermission('manage_payroll')) {
            // Check if company admin can update deductions from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $salaryDeduction->company_id === $user->company->id;
            }
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SalaryDeduction $salaryDeduction): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SalaryDeduction $salaryDeduction): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SalaryDeduction $salaryDeduction): bool
    {
        return $user->hasPermission('manage_payroll');
    }
}
