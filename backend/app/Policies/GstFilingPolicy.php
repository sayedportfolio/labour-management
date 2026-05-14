<?php

namespace App\Policies;

use App\Models\GstFiling;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GstFilingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, GstFiling $GstFiling): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, GstFiling $GstFiling): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, GstFiling $GstFiling): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, GstFiling $GstFiling): bool
    {
        return $user->hasPermission('view_compliance');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, GstFiling $GstFiling): bool
    {
        return $user->hasPermission('view_compliance');
    }
}
