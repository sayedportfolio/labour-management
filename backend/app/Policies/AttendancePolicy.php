<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AttendancePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manage_attendance') || $user->hasPermission('view_attendance');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->hasPermission('manage_attendance')) {
            // Check if company admin can view attendance from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $attendance->labour && $attendance->labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        // Labour can view their own attendance
        return $user->hasPermission('view_attendance') && $user->labour && $attendance->labour_id === $user->labour->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('manage_attendance');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Attendance $attendance): bool
    {
        if ($user->hasPermission('manage_attendance')) {
            // Check if company admin can update attendance from their company
            if ($user->hasPermission('manage_company_profile') && $user->company) {
                return $attendance->labour && $attendance->labour->current_employer_id === $user->company->id;
            }
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasPermission('manage_attendance');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Attendance $attendance): bool
    {
        return $user->hasPermission('manage_attendance');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Attendance $attendance): bool
    {
        return $user->hasPermission('manage_attendance');
    }
}
