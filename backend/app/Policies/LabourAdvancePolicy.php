<?php

namespace App\Policies;

use App\Models\LabourAdvance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabourAdvancePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, LabourAdvance $LabourAdvance): bool
    {
        return $user->hasPermission('manage_payroll');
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
    public function update(User $user, LabourAdvance $LabourAdvance): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, LabourAdvance $LabourAdvance): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, LabourAdvance $LabourAdvance): bool
    {
        return $user->hasPermission('manage_payroll');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, LabourAdvance $LabourAdvance): bool
    {
        return $user->hasPermission('manage_payroll');
    }
}
