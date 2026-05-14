<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LeaveRequestPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, LeaveRequest $LeaveRequest): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can create leave requests for labours in their company.
     */
    public function createForLabour(User $user, int $labourId): bool
    {
        // Check if user is a company admin
        if (!$user->company) {
            return false;
        }

        // Check if labour belongs to the user's company
        $labour = \App\Models\Labour::where('id', $labourId)
            ->where('company_id', $user->company->id)
            ->exists();

        return $labour && $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, LeaveRequest $LeaveRequest): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, LeaveRequest $LeaveRequest): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, LeaveRequest $LeaveRequest): bool
    {
        return $user->hasPermission('view_profile');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, LeaveRequest $LeaveRequest): bool
    {
        return $user->hasPermission('view_profile');
    }
}
