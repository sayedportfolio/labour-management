<?php

namespace App\Policies;

use App\Models\Labour;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabourPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manage_labours') || $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Labour $labour): bool
    {
        if ($user->hasPermission('manage_labours')) {
            // Check if company admin can view labours from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        // Labour can view their own profile
        return $user->hasPermission('view_profile') && $user->labour && $user->labour->id === $labour->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('manage_labours');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Labour $labour): bool
    {
        if ($user->hasPermission('manage_labours')) {
            // Check if company admin can update labours from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        // Labour can update their own profile
        return $user->hasPermission('update_profile') && $user->labour && $user->labour->id === $labour->id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Labour $labour): bool
    {
        return $user->hasPermission('manage_labours');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Labour $labour): bool
    {
        return $user->hasPermission('manage_labours');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Labour $labour): bool
    {
        return $user->hasPermission('manage_labours');
    }
}
