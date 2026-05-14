<?php

namespace App\Policies;

use App\Models\SalaryRecord;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class SalaryRecordPolicy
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
    public function view(User $user, SalaryRecord $salaryRecord): bool
    {
        if ($user->hasPermission('manage_payroll')) {
            // Check if company admin can view salaries from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $salaryRecord->labour && $salaryRecord->labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        // Labour can view their own salary records
        return $user->hasPermission('view_salary') && $user->labour && $salaryRecord->labour_id === $user->labour->id;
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
    public function update(User $user, SalaryRecord $salaryRecord): bool
    {
        if ($user->hasPermission('manage_payroll')) {
            // Check if company admin can update salaries from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $salaryRecord->labour && $salaryRecord->labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, SalaryRecord $salaryRecord): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, SalaryRecord $salaryRecord): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, SalaryRecord $salaryRecord): bool
    {
        return $user->hasPermission('manage_payroll');
    }
}
